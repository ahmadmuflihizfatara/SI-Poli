<?php

namespace App\Http\Controllers;

use App\Models\KeluhanPsikologi;
use App\Models\LogAktivitas;
use App\Models\Pemeriksaan;
use App\Models\Taruna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Data Taruna (khusus admin, route can:admin): taruna yang dipilih di Laporan Kesehatan. */
class TarunaController extends Controller
{
    private const SUMBER_LOG = 'Data Taruna';

    public function index(Request $request): View
    {
        $q = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? null;
        $filter = [
            'tingkat' => array_values(array_filter((array) $request->query('tingkat'), 'is_string')),
            'jenis_kelamin' => array_values(array_filter((array) $request->query('jenis_kelamin'), 'is_string')),
        ];

        return view('data-taruna.data-taruna', [
            'taruna' => Taruna::when($q, fn ($query) => $query->where(fn ($w) => $w->where('nama', 'like', "%$q%")->orWhere('npm', 'like', "%$q%")))
                ->when($filter['tingkat'], fn ($query, $tingkat) => $query->whereIn('tingkat', $tingkat))
                ->when($filter['jenis_kelamin'], fn ($query, $kelamin) => $query->whereIn('jenis_kelamin', $kelamin))
                ->orderBy('nama')
                ->paginate(15)
                ->withQueryString(),
            'q' => $q,
            'filter' => $filter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $taruna = Taruna::create($this->validasi($request));
        LogAktivitas::catat('Tambah', self::SUMBER_LOG, "Taruna {$taruna->nama} ditambahkan (".Taruna::labelTingkat($taruna->tingkat).').');

        return redirect()->route('taruna.index')->with('status', "Taruna {$taruna->nama} berhasil ditambahkan.");
    }

    public function update(Request $request, Taruna $taruna): RedirectResponse
    {
        $taruna->fill($this->validasi($request, $taruna));
        LogAktivitas::catatPerubahan(self::SUMBER_LOG, "Data taruna {$taruna->getOriginal('nama')}", $taruna);
        $taruna->save();

        return back()->with('status', "Data taruna {$taruna->nama} berhasil diubah.");
    }

    /** Taruna yang sudah punya catatan kesehatan tidak dihapus supaya riwayatnya tidak ikut hilang (FK cascade). */
    public function destroy(Taruna $taruna): RedirectResponse
    {
        $punyaRiwayat = $taruna->keluhan()->exists()
            || KeluhanPsikologi::whereBelongsTo($taruna)->exists()
            || Pemeriksaan::whereBelongsTo($taruna)->exists();

        if ($punyaRiwayat) {
            return back()->with('popup', ['nada' => 'gagal', 'judul' => 'Data taruna gagal dihapus', 'pesan' => "Taruna {$taruna->nama} tidak dapat dihapus karena sudah memiliki riwayat kesehatan."]);
        }

        $taruna->delete();
        LogAktivitas::catat('Hapus', self::SUMBER_LOG, "Taruna {$taruna->nama} dihapus.");

        return back()->with('popup', ['nada' => 'hapus', 'judul' => 'Data taruna dihapus', 'pesan' => "Taruna {$taruna->nama} berhasil dihapus dari Data Taruna."]);
    }

    /** @return array{nama: string, npm: ?string, tingkat: ?string, kelas: ?string, jenis_kelamin: ?string, kamar: ?string} */
    private function validasi(Request $request, ?Taruna $taruna = null): array
    {
        return $request->validate([
            'nama' => 'required|string|max:150',
            'npm' => ['nullable', 'string', 'max:20', Rule::unique('taruna', 'npm')->ignore($taruna)],
            'tingkat' => ['nullable', Rule::in(Taruna::TINGKAT)],
            'kelas' => 'nullable|string|max:20',
            'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            'kamar' => 'nullable|string|max:20',
        ], [], ['npm' => 'NPM', 'jenis_kelamin' => 'jenis kelamin']);
    }
}
