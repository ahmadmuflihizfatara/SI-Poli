<?php

namespace App\Http\Controllers;

use App\Models\KegiatanPemeriksaan;
use App\Models\LogAktivitas;
use App\Models\Pemeriksaan;
use App\Models\Taruna;
use App\Services\Kolaborasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pemeriksaan kesehatan massal: dokter/admin membuat kegiatan MPTB (tanggal mulai dipilih, boleh mundur) atau Samapta (mulai hari itu), selesai lewat tombol,
 * lalu mengisi hasil per taruna. MPTB 2 sesi per hari selama berjalan, Samapta satu kali per kegiatan.
 */
class PemeriksaanController extends Controller
{
    public function index(Request $request): View
    {
        $selesai = collect(Pemeriksaan::WAJIB)->map(fn ($k) => "$k IS NOT NULL")->implode(' AND ');

        return view('pemeriksaan-kesehatan.pemeriksaan-kesehatan', [
            'riwayat' => KegiatanPemeriksaan::withCount(['pemeriksaan as diperiksa' => fn ($q) => $q->whereRaw($selesai)])
                ->withMax('pemeriksaan as diperbarui', 'updated_at')
                ->withCasts(['diperbarui' => 'datetime'])
                ->unless($request->user()->can('riwayat-pemeriksaan'), fn ($q) => $q->whereNull('tanggal_selesai'))
                ->latest('tanggal_mulai')->latest('id')
                ->get(),
            'totalTaruna' => ['MPTB' => $this->taruna('MPTB')->count(), 'Samapta' => Taruna::count()],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // isian tambahan yang dibiarkan kosong diabaikan
        $request->merge(['tambahan' => array_values(array_filter(array_map(fn ($t) => trim((string) $t), (array) $request->input('tambahan', []))))]);
        $data = $request->validate([
            'jenis' => 'required|in:MPTB,Samapta,Lainnya',
            'nama' => 'required|string|max:150',
            'keterangan' => 'nullable|string|max:255',
            'tanggal_mulai' => 'exclude_unless:jenis,MPTB|required|date|before_or_equal:today',
            // Lainnya: data yang diambil dipilih sendiri (kolom bawaan dan/atau isian tambahan)
            'standar' => 'exclude_unless:jenis,Lainnya|array|required_without:tambahan',
            'standar.*' => [Rule::in(Pemeriksaan::HASIL)],
            'tambahan' => 'exclude_unless:jenis,Lainnya|array|max:10',
            'tambahan.*' => 'string|max:60|distinct:ignore_case',
        ], [
            'tanggal_mulai.before_or_equal' => 'Tanggal mulai tidak boleh melewati hari ini.',
            'standar.required_without' => 'Pilih minimal satu data yang diambil atau tambahkan isian sendiri.',
            'tambahan.*.distinct' => 'Nama isian tambahan tidak boleh sama.',
        ], ['nama' => 'nama pemeriksaan kesehatan', 'tanggal_mulai' => 'tanggal mulai', 'tambahan' => 'isian tambahan', 'tambahan.*' => 'nama isian tambahan']);

        $isian = $data['jenis'] === 'Lainnya'
            ? ['standar' => array_values(array_intersect(Pemeriksaan::HASIL, $data['standar'] ?? [])), 'tambahan' => $data['tambahan'] ?? []]
            : null;
        $kegiatan = KegiatanPemeriksaan::create(array_diff_key($data, array_flip(['standar', 'tambahan']))
            + ['isian' => $isian, 'tanggal_mulai' => today(), 'created_by' => $request->user()->id]);
        $diambil = $isian ? ' Data diambil: '.collect($kegiatan->kolomHasil())->map(fn ($k) => Pemeriksaan::LABEL_HASIL[$k][0])->merge($kegiatan->isianTambahan())->implode(', ').'.' : '';
        LogAktivitas::catat('Tambah', "Pemeriksaan {$kegiatan->jenis}", "Pemeriksaan {$kegiatan->nama} ({$kegiatan->labelRentang()}) ditambahkan.$diambil");

        return redirect()->route('pemeriksaan-kesehatan.show', $kegiatan)->with('popup', [
            'judul' => 'Pemeriksaan dimulai',
            'pesan' => "Pemeriksaan {$kegiatan->nama} sudah berjalan. Isi hasil tiap taruna di tabel, lalu simpan perubahan.",
            'tombol' => 'Mulai isi hasil',
        ]);
    }

    /** Setelah selesai hasil pemeriksaan tidak bisa diubah; khusus MPTB bisa dibuka lagi lewat aktifkan(). */
    public function selesaikan(KegiatanPemeriksaan $kegiatan): RedirectResponse
    {
        if (! $kegiatan->selesai()) {
            $kegiatan->update(['tanggal_selesai' => $kegiatan->tanggalAkhir()]);
            LogAktivitas::catat('Edit', "Pemeriksaan {$kegiatan->jenis}", "Pemeriksaan {$kegiatan->nama} dinyatakan selesai ({$kegiatan->labelRentang()}).");
        }

        return redirect()->route('pemeriksaan-kesehatan.show', $kegiatan)->with('popup', [
            'judul' => 'Pemeriksaan selesai',
            'pesan' => "Pemeriksaan {$kegiatan->nama} ditutup ({$kegiatan->labelRentang()}). Hasilnya kini hanya bisa dilihat dan diekspor.",
        ]);
    }

    /** Membuka kembali MPTB yang sudah selesai; hasil yang ada tetap tersimpan dan bisa diisi lagi. */
    public function aktifkan(KegiatanPemeriksaan $kegiatan): RedirectResponse
    {
        abort_unless($kegiatan->jenis === 'MPTB', 404);

        if ($kegiatan->selesai()) {
            $rentangLama = $kegiatan->labelRentang();
            $kegiatan->update(['tanggal_selesai' => null]);
            LogAktivitas::catat('Edit', "Pemeriksaan {$kegiatan->jenis}", "Pemeriksaan {$kegiatan->nama} ($rentangLama) diaktifkan kembali.");
        }

        return redirect()->route('pemeriksaan-kesehatan.show', $kegiatan)->with('popup', [
            'judul' => 'Pemeriksaan diaktifkan kembali',
            'pesan' => "Pemeriksaan {$kegiatan->nama} berjalan lagi. Hasil yang sudah ada tetap tersimpan dan bisa dilanjutkan.",
            'tombol' => 'Lanjut isi hasil',
        ]);
    }

    /** Hanya kegiatan yang sudah selesai yang bisa dihapus; seluruh hasilnya ikut terhapus (cascade), log tetap ada. */
    public function destroy(KegiatanPemeriksaan $kegiatan): RedirectResponse
    {
        if (! $kegiatan->selesai()) {
            return back()->with('popup', ['nada' => 'gagal', 'judul' => 'Pemeriksaan gagal dihapus', 'pesan' => "Pemeriksaan {$kegiatan->nama} masih berjalan. Selesaikan dulu sebelum menghapusnya."]);
        }

        DB::transaction(function () use ($kegiatan): void {
            LogAktivitas::catat('Hapus', "Pemeriksaan {$kegiatan->jenis}", "Pemeriksaan {$kegiatan->nama} ({$kegiatan->labelRentang()}) dihapus beserta {$kegiatan->pemeriksaan()->count()} hasil.");
            $kegiatan->delete();
        });

        return redirect()->route('pemeriksaan-kesehatan.index')->with('popup', [
            'nada' => 'hapus', 'judul' => 'Pemeriksaan dihapus',
            'pesan' => "Pemeriksaan {$kegiatan->nama} beserta seluruh hasilnya sudah dihapus. Catatan di log sistem tetap tersimpan.",
        ]);
    }

    /** Semua hasil pemeriksaan satu taruna dalam satu kegiatan (MPTB: per sesi, terbaru di atas). */
    public function detail(Request $request, KegiatanPemeriksaan $kegiatan, Taruna $taruna): View
    {
        $this->pastikanBisaDilihat($request, $kegiatan);
        abort_if($kegiatan->jenis === 'MPTB' && $taruna->tingkat !== 'I', 404);

        return view('pemeriksaan-kesehatan.detail-taruna', [
            'kegiatan' => $kegiatan,
            'taruna' => $taruna,
            'hasil' => $kegiatan->pemeriksaan()->where('taruna_id', $taruna->id)->orderByDesc('periode')->orderBy('sesi')->get(), // 'Malam' < 'Pagi': malam di atas pagi pada hari yang sama
        ]);
    }

    public function show(Request $request, KegiatanPemeriksaan $kegiatan): View
    {
        $this->pastikanBisaDilihat($request, $kegiatan);

        // Samapta & Lainnya: satu kali periksa per kegiatan (tabel yang sama; kolom Lainnya sesuai data yang dipilih)
        if ($kegiatan->jenis !== 'MPTB') {
            $taruna = $this->baris($this->taruna($kegiatan->jenis), $kegiatan, '', '');

            return view('pemeriksaan-kesehatan.samapta', [
                'kegiatan' => $kegiatan,
                'taruna' => $taruna->groupBy('tingkat'),
                'totalTaruna' => $taruna->count(),
            ]);
        }

        // Parameter tidak valid jatuh ke default (hari ini, dibatasi ke rentang kegiatan), bukan error.
        $tanggalTersedia = $kegiatan->daftarTanggal();
        $q = Validator::make($request->query(), ['tanggal' => [Rule::in($tanggalTersedia)], 'sesi' => 'in:Pagi,Malam'])->valid();
        $tanggal = $q['tanggal'] ?? min(max(today(), $kegiatan->tanggal_mulai), $kegiatan->tanggalAkhir())->toDateString();
        $sesi = $q['sesi'] ?? 'Pagi';

        return view('pemeriksaan-kesehatan.mptb', [
            'kegiatan' => $kegiatan,
            'tanggalTersedia' => $tanggalTersedia,
            'tanggal' => $tanggal,
            'sesi' => $sesi,
            'taruna' => $this->baris($this->taruna('MPTB'), $kegiatan, $tanggal, $sesi),
        ]);
    }

    public function eksporPdf(Request $request, KegiatanPemeriksaan $kegiatan): Response
    {
        $data = $this->dataEkspor($request, $kegiatan);
        $namaFile = 'pemeriksaan-'.strtolower($kegiatan->jenis).'-'.($data['tanggal'] ?: today()->toDateString()).'.pdf';

        return Pdf::loadView('pemeriksaan-kesehatan.ekspor-pdf', $data + ['kegiatan' => $kegiatan])
            ->setPaper('a4', 'landscape')
            ->download($namaFile);
    }

    public function eksporExcel(Request $request, KegiatanPemeriksaan $kegiatan): StreamedResponse
    {
        $data = $this->dataEkspor($request, $kegiatan);
        $namaFile = 'pemeriksaan-'.strtolower($kegiatan->jenis).'-'.($data['tanggal'] ?: today()->toDateString()).'.csv';

        return response()->streamDownload(function () use ($data, $kegiatan): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new RuntimeException('Tidak dapat membuka aliran untuk ekspor pemeriksaan.');
            }

            if (fwrite($output, "\xEF\xBB\xBF") === false) {
                throw new RuntimeException('Gagal menulis penanda UTF-8 untuk ekspor pemeriksaan.');
            }

            $metadata = [
                ['Pemeriksaan Kesehatan', $kegiatan->nama],
                ['Jenis', $kegiatan->jenis],
                ['Periode', $kegiatan->jenis === 'MPTB' ? $data['tanggal'].' - Sesi '.$data['sesi'] : $kegiatan->labelRentang()],
                [],
                [
                    'Nama',
                    ...array_map(fn ($k) => Pemeriksaan::LABEL_HASIL[$k][0].(Pemeriksaan::LABEL_HASIL[$k][2] ? ' ('.Pemeriksaan::LABEL_HASIL[$k][2].')' : ''), $kegiatan->kolomHasil()),
                    ...$kegiatan->isianTambahan(),
                    'Tanda tangan dokter penanggung jawab',
                ],
            ];

            foreach ($metadata as $baris) {
                if (fputcsv($output, array_map(fn ($nilai) => $this->nilaiCsv($nilai), $baris), ';', '"', '') === false) {
                    throw new RuntimeException('Gagal menulis data ekspor pemeriksaan.');
                }
            }

            foreach ($data['baris'] as $baris) {
                $hasil = $baris['hasil'];
                $kolom = [
                    $baris['taruna']->nama,
                    ...array_map(fn ($k) => $hasil?->$k, $kegiatan->kolomHasil()),
                    ...array_map(fn ($label) => $hasil?->tambahan[$label] ?? null, $kegiatan->isianTambahan()),
                    '',
                ];

                if (fputcsv($output, array_map(fn ($nilai) => $this->nilaiCsv($nilai), $kolom), ';', '"', '') === false) {
                    throw new RuntimeException('Gagal menulis data ekspor pemeriksaan.');
                }
            }

            fclose($output);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function simpan(Request $request, KegiatanPemeriksaan $kegiatan): RedirectResponse
    {
        if ($kegiatan->selesai()) {
            return back()->with('popup', ['nada' => 'gagal', 'judul' => 'Perubahan gagal disimpan', 'pesan' => "Pemeriksaan {$kegiatan->nama} sudah selesai, hasilnya tidak bisa diubah lagi."]);
        }

        if ($kegiatan->jenis !== 'MPTB') {
            $hasil = $this->simpanHasil($request, $kegiatan, '', '');

            return redirect()->route('pemeriksaan-kesehatan.show', $kegiatan)
                ->with('status', "Data pemeriksaan {$kegiatan->nama} berhasil disimpan ($hasil).");
        }

        $v = $request->validate([
            'tanggal' => ['required', Rule::in($kegiatan->daftarTanggal()), 'before_or_equal:today'],
            'sesi' => 'required|in:Pagi,Malam',
        ]);
        $hasil = $this->simpanHasil($request, $kegiatan, $v['tanggal'], $v['sesi']);

        return redirect()->route('pemeriksaan-kesehatan.show', ['kegiatan' => $kegiatan] + $v)
            ->with('status', 'Data pemeriksaan sesi '.strtolower($v['sesi'])." berhasil disimpan ($hasil).");
    }

    /** Pengasuh hanya bisa membuka rikkes yang masih aktif. */
    private function pastikanBisaDilihat(Request $request, KegiatanPemeriksaan $kegiatan): void
    {
        abort_if($kegiatan->selesai() && $request->user()->cannot('riwayat-pemeriksaan'), 404);
    }

    /** MPTB = masa pengenalan taruna baru, jadi hanya tingkat I; taruna purna (sudah lulus) tidak ikut pemeriksaan. */
    private function taruna(string $jenis): Collection
    {
        return Taruna::query()
            ->where(fn ($q) => $q->whereNull('tingkat')->orWhere('tingkat', '!=', 'Purna'))
            ->when($jenis === 'MPTB', fn ($q) => $q->where('tingkat', 'I'))
            ->orderBy('tingkat')->orderBy('nama')
            ->get();
    }

    /** @return Collection<int, Pemeriksaan> hasil satu sesi, per taruna_id */
    private function hasilSesi(KegiatanPemeriksaan $kegiatan, string $periode, string $sesi): Collection
    {
        return $kegiatan->pemeriksaan()->where(compact('periode', 'sesi'))->get()->keyBy('taruna_id');
    }

    /** Bentuk baris yang dipakai tabel input MPTB/Samapta. */
    private function baris(Collection $taruna, KegiatanPemeriksaan $kegiatan, string $periode, string $sesi): Collection
    {
        $hasil = $this->hasilSesi($kegiatan, $periode, $sesi);
        // MPTB: keluhan & terapi dari sesi sebelumnya (malam <- pagi hari itu, pagi <- malam kemarin)
        $sebelumnya = match ($sesi) {
            'Malam' => $this->hasilSesi($kegiatan, $periode, 'Pagi'),
            'Pagi' => $this->hasilSesi($kegiatan, Carbon::parse($periode)->subDay()->toDateString(), 'Malam'),
            default => collect(),
        };

        return $taruna->map(fn (Taruna $t) => [
            'id' => $t->id,
            'nama' => $t->nama,
            'tingkat' => $t->tingkat,
            // identitas untuk popup ringkas saat baris di-hover
            'info' => $t->only('npm', 'kelas', 'kamar', 'jenis_kelamin'),
            'keluhan_sebelumnya' => $sebelumnya->get($t->id)?->keluhan ?: '-',
            'terapi_sebelumnya' => $sebelumnya->get($t->id)?->terapi ?: '-',
            'hasil' => collect(Pemeriksaan::HASIL)->mapWithKeys(fn ($k) => [$k => (string) $hasil->get($t->id)?->$k])->all()
                // isian tambahan (Lainnya) per urutan label, sama dengan nama isian data[id][tambahan][urutan]
                + ['tambahan' => array_map(fn ($label) => (string) ($hasil->get($t->id)?->tambahan[$label] ?? ''), $kegiatan->isianTambahan())],
        ]);
    }

    /**
     * @return array{
     *     tanggal: string,
     *     sesi: string,
     *     baris: Collection<int, array{taruna: Taruna, hasil: ?Pemeriksaan}>
     * }
     */
    private function dataEkspor(Request $request, KegiatanPemeriksaan $kegiatan): array
    {
        $tanggal = '';
        $sesi = '';
        $query = $kegiatan->pemeriksaan();

        if ($kegiatan->jenis === 'MPTB') {
            $pilihan = $request->validate([
                'tanggal' => ['sometimes', 'required', Rule::in($kegiatan->daftarTanggal()), 'before_or_equal:today'],
                'sesi' => ['sometimes', 'required', 'in:Pagi,Malam'],
            ]);
            $tanggal = $pilihan['tanggal'] ?? min(max(today(), $kegiatan->tanggal_mulai), $kegiatan->tanggalAkhir())->toDateString();
            $sesi = $pilihan['sesi'] ?? 'Pagi';
            $query->where('periode', $tanggal)->where('sesi', $sesi);
        }

        $hasil = $query->get()->keyBy('taruna_id');
        $baris = $this->taruna($kegiatan->jenis)
            ->map(fn (Taruna $taruna): array => ['taruna' => $taruna, 'hasil' => $hasil->get($taruna->id)]);

        return compact('tanggal', 'sesi', 'baris');
    }

    private function nilaiCsv(mixed $nilai): string
    {
        $nilai = (string) ($nilai ?? '');

        return preg_match('/^[\t\r ]*[=+\-@]/', $nilai) ? "'".$nilai : $nilai;
    }

    /**
     * Simpan baris yang berubah saja; tiap taruna yang berubah dicatat satu log.
     * Mengisi baris baru dan mengubah baris lama sama-sama cukup akses ubah-pemeriksaan (dijaga rute). Mengembalikan ringkasan untuk pesan status.
     */
    private function simpanHasil(Request $request, KegiatanPemeriksaan $kegiatan, string $periode, string $sesi): string
    {
        $jenis = $kegiatan->jenis;
        $taruna = $this->taruna($jenis)->keyBy('id');
        $kolom = $kegiatan->kolomHasil();
        $tambahan = $kegiatan->isianTambahan();
        $aturan = [
            'tekanan_darah' => 'nullable|string|max:20',
            'nadi' => 'nullable|integer|between:0,300',
            'suhu' => 'nullable|numeric|between:30,45',
            'saturasi' => 'nullable|integer|between:50,100',
            'pernapasan' => 'nullable|integer|between:0,100',
            'keluhan' => 'nullable|string|max:255',
            'terapi' => 'nullable|string|max:255',
        ];

        // "37,5" dari keyboard Indonesia diterima sebagai 37.5
        $request->merge(['data' => array_map(
            fn ($r) => is_array($r) && is_string($r['suhu'] ?? null) ? ['suhu' => str_replace(',', '.', $r['suhu'])] + $r : $r,
            (array) $request->input('data', []),
        )]);

        $data = $request->validate(
            ['data' => 'array']
            + collect($kolom)->mapWithKeys(fn ($k) => ["data.*.$k" => $aturan[$k]])->all()
            + ($tambahan ? ['data.*.tambahan' => 'array', 'data.*.tambahan.*' => 'nullable|string|max:255'] : []),
            [],
            $taruna->flatMap(fn ($t) => collect($kolom)->mapWithKeys(fn ($k) => ["data.{$t->id}.$k" => str_replace('_', ' ', $k).' '.$t->nama])
                ->merge(collect($tambahan)->mapWithKeys(fn ($label, $i) => ["data.{$t->id}.tambahan.$i" => "$label {$t->nama}"])))->all()
        )['data'] ?? [];

        $jumlah = 0;
        // pengisian bersama: akun lain di halaman ini diberi tahu bahwa isiannya sudah tersimpan
        Kolaborasi::catatSimpan($request->input('_kolab'), $request->user());
        // nilai per isian untuk log: kolom bawaan (label "tekanan darah") lalu isian tambahan (label buatan pembuat kegiatan)
        $rata = fn (array $nilai) => collect($nilai)->except('tambahan')->mapWithKeys(fn ($v, $k) => [str_replace('_', ' ', $k) => $v])->all() + (array) ($nilai['tambahan'] ?? []);
        DB::transaction(function () use ($data, $taruna, $kegiatan, $jenis, $periode, $sesi, $kolom, $tambahan, $rata, &$jumlah) {
            // Id taruna di luar daftar jenis ini (mis. tingkat II di MPTB) diabaikan.
            foreach (array_intersect_key($data, $taruna->all()) as $id => $baris) {
                $isi = array_intersect_key((array) $baris, array_flip($kolom)) + array_fill_keys($kolom, null);
                if ($tambahan) {
                    // disimpan per label; isian kosong tidak ikut disimpan
                    $nilai = (array) ($baris['tambahan'] ?? []);
                    $isi['tambahan'] = array_filter(array_combine($tambahan, array_map(fn ($i) => $nilai[$i] ?? null, array_keys($tambahan))), fn ($v) => $v !== null) ?: null;
                }
                $p = Pemeriksaan::firstOrNew(['taruna_id' => $id, 'kegiatan_pemeriksaan_id' => $kegiatan->id, 'periode' => $periode, 'sesi' => $sesi]);
                $sebelum = $rata(collect(array_keys($isi))->mapWithKeys(fn ($k) => [$k => $p->getOriginal($k)])->all());
                $p->fill($isi + ['jenis' => $jenis])->setRelation('kegiatan', $kegiatan);
                $baru = ! $p->exists;

                // Baris kosong yang belum pernah disimpan tidak perlu dibuat.
                if ($baru ? ! array_filter($isi, fn ($v) => $v !== null) : ! $p->isDirty(array_keys($isi))) {
                    continue;
                }
                // nilai baru apa adanya dari isian (mis. suhu "38", bukan "38.0")
                $sesudah = $rata(array_intersect_key($p->getAttributes(), array_flip($kolom)) + ['tambahan' => $p->tambahan]);
                $semua = array_unique([...array_keys($rata(array_fill_keys($kolom, null))), ...$tambahan]);
                $rincian = $baru
                    ? 'ditambahkan: '.collect($semua)->map(fn ($k) => $k.' '.($sesudah[$k] ?? '-'))->implode(', ')
                    : 'diubah: '.collect($semua)->filter(fn ($k) => (string) ($sebelum[$k] ?? '') !== (string) ($sesudah[$k] ?? ''))
                        ->map(fn ($k) => $k.' dari '.($sebelum[$k] ?? '-').' menjadi '.($sesudah[$k] ?? '-'))->implode(', ');
                $p->save();

                LogAktivitas::catat($baru ? 'Tambah' : 'Edit', "Pemeriksaan $jenis",
                    "Hasil pemeriksaan $jenis taruna {$taruna[$id]->nama} ({$p->labelPeriode()}) $rincian.", pemeriksaanId: $p->id);
                $jumlah++;
            }
        });

        return "$jumlah taruna diperbarui";
    }
}
