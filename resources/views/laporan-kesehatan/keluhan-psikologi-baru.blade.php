{{-- laporan-kesehatan/keluhan-psikologi-baru.blade.php — formulir "Tambah keluhan" psikolog, susunan & gaya sama dengan keluhan-baru.blade.php (perawat):
     bagian terbuka berjenjang (partial formulir-berjenjang): Informasi Umum → Informasi Keluhan → Tindak Lanjut --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['judul' => 'Tambahkan Keluhan Baru'])
    @include('laporan-kesehatan.partials.formulir-berjenjang')
</head>
<body class="overflow-x-hidden">

    @include('partials.sidebar')

    @php
        $wajib = '<span class="pl-req" aria-hidden="true">*</span>';
        // [nomor, judul, penjelasan, tahap terbuka]
        $bagian = [
            'umum' => [1, 'Informasi Umum', 'Taruna yang melapor keluhan psikologi dan psikolog pemeriksa.', 1],
            'keluhan' => [2, 'Informasi Keluhan', 'Keluhan yang dinyatakan dan terapi psikologi.', 2],
            'lanjut' => [3, 'Tindak Lanjut', 'Kelanjutan konseling dan jadwal berikutnya.', 3],
        ];
        $bertahap = $errors->isEmpty(); // gagal validasi: semua bagian langsung tampil supaya isian yang salah terlihat
        // label => selisih hari; "1 minggu" diisi otomatis saat "Masih lanjut" dipilih
        $pintasanKonseling = ['Besok' => 1, '3 hari lagi' => 3, '1 minggu' => 7, '2 minggu' => 14];
    @endphp

    <main class="pl-main">

        <header class="pl-page-head">
            <div>
                <a href="{{ route('laporan-kesehatan.index') }}" class="pl-back" data-batal>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    Kembali
                </a>
                <h1 class="pl-page-title">Tambahkan Keluhan Baru</h1>
                <p class="pl-page-sub">Tambahkan informasi konseling taruna yang melaporkan keluhan baru. Kolom bertanda * wajib diisi.</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="pl-alert pl-alert-accent pl-alert--ikon" role="alert">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('laporan-kesehatan.psikologi.store') }}" class="pl-form kb-form" id="form-keluhan">
            @csrf

            @foreach ($bagian as $kunci => [$nomor, $judul, $penjelasan, $tahap])
                <section class="pl-panel" id="bagian-{{ $kunci }}" aria-labelledby="judul-{{ $kunci }}" data-bagian="{{ $kunci }}" data-tahap="{{ $tahap }}" {{ $bertahap && $tahap > 1 ? 'hidden' : '' }}>
                    @include('laporan-kesehatan.partials.kepala-bagian')

                    @switch($kunci)
                        @case('umum')
                            @include('partials.pilih-taruna', ['taruna' => $taruna, 'wajib' => $wajib])
                            {{-- dipilih petugas, bukan otomatis dari akun yang menambahkan (akun pencatat tetap disimpan di created_by) --}}
                            @include('partials.combobox', [
                                'id' => 'cari-pemeriksa', 'name' => 'pemeriksa_id', 'label' => 'Psikolog pemeriksa', 'wajib' => $wajib,
                                'placeholder' => $pegawai->isEmpty() ? 'Belum ada data psikolog' : 'Ketik nama psikolog', 'terpilih' => old('pemeriksa_id'),
                                'opsi' => $pegawai->map(fn ($p) => ['id' => $p->id, 'nama' => $p->nama]),
                            ])
                            @break

                        @case('keluhan')
                            <div class="pl-fields">
                                <div class="pl-field pl-field--wide">
                                    <label class="pl-field-label" for="keluhan">Keluhan{!! $wajib !!}</label>
                                    <textarea class="pl-input" id="keluhan" name="keluhan" required>{{ old('keluhan') }}</textarea>
                                </div>
                                <div class="pl-field pl-field--wide">
                                    <label class="pl-field-label" for="terapi">Terapi psikologi{!! $wajib !!}</label>
                                    <textarea class="pl-input" id="terapi" name="terapi" required aria-describedby="terapi-hint">{{ old('terapi') }}</textarea>
                                    <div class="pl-field-hint" id="terapi-hint">Satu terapi per baris.</div>
                                </div>
                            </div>
                            @break

                        @case('lanjut')
                            <div class="pl-fields kb-lanjut">
                                <fieldset class="pl-field">
                                    <legend class="mb-2">Melanjutkan konseling?{!! $wajib !!}</legend>
                                    <div class="pl-options">
                                        @foreach (['1' => 'Masih lanjut', '0' => 'Tidak'] as $nilai => $label)
                                            <label class="pl-option"><input type="radio" name="lanjut_konseling" value="{{ $nilai }}" required @checked(old('lanjut_konseling') === (string) $nilai)>{{ $label }}</label>
                                        @endforeach
                                    </div>
                                </fieldset>
                                {{-- tampil & wajib hanya saat konseling dilanjutkan (partial tanggal-konseling) --}}
                                <div class="pl-field" id="kolom-tanggal">
                                    <label class="pl-field-label" for="tanggal_konseling_selanjutnya">Tanggal konseling selanjutnya{!! $wajib !!}</label>
                                    @include('partials.pilih-tanggal', [
                                        'id' => 'tanggal_konseling_selanjutnya', 'name' => 'tanggal_konseling_selanjutnya', 'nilai' => old('tanggal_konseling_selanjutnya'), 'gaya' => 'tombol',
                                        'min' => today()->toDateString(), 'wajib' => old('lanjut_konseling') === '1', 'pintasan' => $pintasanKonseling,
                                    ])
                                    <div class="pl-field-hint">Terisi otomatis 1 minggu lagi saat "Masih lanjut" dipilih; ubah bila perlu.</div>
                                </div>
                            </div>
                            @break
                    @endswitch
                </section>
            @endforeach

            <div class="pl-form-actions">
                <p class="pl-field-hint" role="status" data-petunjuk>{{ $bertahap ? 'Isi kolom bertanda * di atas untuk membuka bagian berikutnya.' : '' }}</p>
                <a href="{{ route('laporan-kesehatan.index') }}" class="pl-btn pl-btn-ghost" data-batal>Batal</a>
                <button type="submit" class="pl-btn pl-btn-primary" {{ $bertahap ? 'hidden disabled' : '' }}>Tambahkan keluhan</button>
            </div>
        </form>
    </main>

    @include('partials.konfirmasi', [
        'id' => 'konfirmasi-batal', 'nada' => 'secondary', 'ikon' => 'hapus', 'tautan' => route('laporan-kesehatan.index'),
        'judul' => 'Buang isian keluhan ini?', 'pesan' => 'Isian yang sudah diketik akan hilang dan tidak tersimpan.',
        'tombol' => 'Ya, buang isian', 'tombolTutup' => 'Lanjut mengisi',
    ])

    @include('laporan-kesehatan.partials.tanggal-konseling')

    @include('partials.kolaborasi', [
        'form' => 'form-keluhan', 'kanal' => "draf.konseling-baru.$draf", 'ubah' => true,
        'sekali' => true, 'selesai' => route('laporan-kesehatan.index'), 'draf' => $draf,
    ])

    <script>
        (() => {
            const form = document.getElementById('form-keluhan');
            const isian = () => new URLSearchParams(new FormData(form)).toString();
            let isianAwal = null;

            // "Masih lanjut": tanggal konseling diisi otomatis 1 minggu lagi lewat pintasan kalender, kecuali petugas sudah memilih tanggal sendiri.
            // Pilihan dari akun lain (pengisian bersama, isTrusted false) tidak mengisi otomatis: tanggalnya ikut terkirim dari akun itu.
            const wadahTanggal = document.getElementById('tanggal_konseling_selanjutnya').closest('[data-pilih-tanggal]');
            const nilaiTanggal = wadahTanggal.querySelector('.pl-date__nilai');
            form.addEventListener('change', (e) => {
                if (!e.isTrusted || e.target.name !== 'lanjut_konseling' || e.target.value !== '1' || nilaiTanggal.value) { return; }
                wadahTanggal.querySelector('[data-pintas="7"]').click();
                e.target.focus();
            });

            // Batal/Kembali: minta konfirmasi bila form sudah diisi. Setelah gagal validasi isian lama selalu dianggap sudah diisi.
            const konfirmasi = document.getElementById('konfirmasi-batal');
            document.querySelectorAll('[data-batal]').forEach((tautan) => tautan.addEventListener('click', (e) => {
                if (isian() === isianAwal) { return; }
                e.preventDefault();
                konfirmasi.showModal();
            }));

            // setelah skrip combobox & kalender (DOMContentLoaded) selesai menyiapkan isiannya
            document.addEventListener('DOMContentLoaded', () => {
                isianAwal = @json($errors->any()) ? '' : isian();
            });
        })();
    </script>
</body>
</html>
