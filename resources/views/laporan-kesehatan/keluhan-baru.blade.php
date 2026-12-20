{{-- laporan-kesehatan/keluhan-baru.blade.php — formulir "Tambah keluhan" design system Pagi (warna palet aplikasi): isian bergaya popup Catat Kontrol,
     bagian terbuka berjenjang (partial formulir-berjenjang): Informasi Umum → Kondisi Kesehatan + Informasi Keluhan → Tindak Lanjut.
     $klb = dipakai juga untuk keluhan Kejadian Luar Biasa: tanpa tingkat keparahan, simpan & kembali ke halaman KLB. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['judul' => 'Tambahkan Keluhan Baru'])
    @include('laporan-kesehatan.partials.formulir-berjenjang')
    <style>
        /* tanggal + jam laporan sebaris, bertumpuk di layar sempit */
        .kb-waktu { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: .75rem; }
        @media (max-width: 640px) { .kb-waktu { grid-template-columns: minmax(0, 1fr); } }
        /* skala nyeri NRS 0–10 (partial input-vital): tombol angka rapat */
        .kb-form .pl-nrs .pl-option { justify-content: center; padding: 0; border-radius: .75rem; font-variant-numeric: tabular-nums; }
        /* tingkat keparahan: ikon + warna semantik (hijau/kuning/merah) saat dipilih */
        .kb-parah svg { width: 1.125rem; height: 1.125rem; flex: none; }
        .kb-parah--ringan svg { color: #146b5f; }
        .kb-parah--sedang svg { color: #a88508; }
        .kb-parah--berat svg { color: #b42318; }
        .kb-form .kb-parah--ringan:has(input:checked) { background: #146b5f; color: #fff; }
        .kb-form .kb-parah--sedang:has(input:checked) { background: #f4cf57; color: #232620; }
        .kb-form .kb-parah--berat:has(input:checked) { background: #b42318; color: #fff; }
        .kb-form .kb-parah:has(input:checked) svg { color: currentColor; }
        .kb-form .kb-parah:has(input:checked):hover { filter: brightness(.93); }
        /* baris terapi/obat: bernomor, kolom terapi : aturan pakai = 3 : 1 (sama dengan popup Catat Kontrol) */
        .kb-form #daftar-obat { counter-reset: obat; }
        .kb-form [data-baris-obat] { align-items: flex-start; }
        .kb-form [data-baris-obat]::before { counter-increment: obat; content: counter(obat); display: grid; place-items: center; width: 1.75rem; height: 1.75rem; flex: none;
            margin-top: calc(var(--tinggi-label) + (var(--tinggi-isian) - 1.75rem) / 2); border-radius: var(--radius-full); background: var(--strong); color: var(--on-primary); font: 600 max(12px, .75rem)/1 var(--font-sans); }
        .kb-form [data-kolom-obat] { grid-template-columns: minmax(0, 3fr) minmax(0, 1fr); }
        .kb-form [data-hapus-obat] { width: 2rem; height: 2rem; margin-top: calc(var(--tinggi-label) + (var(--tinggi-isian) - 2rem) / 2); }
        .kb-form [data-hapus-obat] svg { width: 1rem; height: 1rem; }
        .kb-form .kb-grup-obat { font: 600 1.125rem/1.3 var(--font-sans); color: var(--heading); }
        @media (max-width: 640px) { .kb-form [data-kolom-obat] { grid-template-columns: minmax(0, 1fr); } }
    </style>
</head>
<body class="overflow-x-hidden">

    @include('partials.sidebar')

    @php
        $klb ??= null;
        $kembali = $klb ? route('klb.show', $klb) : route('laporan-kesehatan.index');
        $wajib = '<span class="pl-req" aria-hidden="true">*</span>';
        $ikonTanda = 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z';
        // [tingkat, kelas warna, ikon, hari kontrol yang diisi otomatis (harus ada di Keluhan::PINTASAN_KONTROL)]
        $keparahan = [
            ['Ringan', 'kb-parah--ringan', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 7],
            ['Sedang', 'kb-parah--sedang', 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z', 3],
            ['Berat', 'kb-parah--berat', $ikonTanda, 1],
        ];
        // [nomor, judul, penjelasan, tahap terbuka]
        $bagian = [
            'umum' => [1, 'Informasi Umum', 'Taruna yang melapor, waktu laporan, dan pegawai pemeriksa.', 1],
            'kondisi' => [2, 'Kondisi Kesehatan', 'Tanda vital saat taruna diperiksa.', 2],
            'keluhan' => [3, 'Informasi Keluhan', 'Keluhan, terapi, dan hasil pemeriksaan.', 2],
            'lanjut' => [4, 'Tindak Lanjut', $klb ? 'Jadwal kontrol berikutnya dan rujukan.' : 'Tingkat keparahan, jadwal kontrol berikutnya, dan rujukan.', 3],
        ];
        $bertahap = $errors->isEmpty(); // gagal validasi: semua bagian langsung tampil supaya isian yang salah terlihat
    @endphp

    <main class="pl-main">

        <header class="pl-page-head">
            <div>
                <a href="{{ $kembali }}" class="pl-back" data-batal>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    Kembali
                </a>
                <h1 class="pl-page-title">Tambahkan Keluhan Baru</h1>
                <p class="pl-page-sub">{{ $klb ? "Tambahkan keluhan taruna pada {$klb->nama}." : 'Tambahkan informasi kontrol taruna yang melaporkan keluhan baru.' }} Kolom bertanda * wajib diisi.</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="pl-alert pl-alert-accent pl-alert--ikon" role="alert">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ $klb ? route('klb.keluhan.store', $klb) : route('laporan-kesehatan.store') }}" class="pl-form kb-form" id="form-keluhan">
            @csrf

            @foreach ($bagian as $kunci => [$nomor, $judul, $penjelasan, $tahap])
                <section class="pl-panel" id="bagian-{{ $kunci }}" aria-labelledby="judul-{{ $kunci }}" data-bagian="{{ $kunci }}" data-tahap="{{ $tahap }}" {{ $bertahap && $tahap > 1 ? 'hidden' : '' }}>
                    @include('laporan-kesehatan.partials.kepala-bagian')

                    @switch($kunci)
                        @case('umum')
                            @include('partials.pilih-taruna', ['taruna' => $taruna, 'wajib' => $wajib])
                            {{-- tanggal & jam terpisah di layar, dikirim sebagai satu waktu_laporan (digabung saat submit) --}}
                            <div class="pl-field">
                                <span class="pl-field-label" id="label-waktu-laporan">Waktu laporan{!! $wajib !!}</span>
                                <div class="kb-waktu" role="group" aria-labelledby="label-waktu-laporan" aria-describedby="waktu-laporan-hint">
                                    @include('partials.pilih-tanggal', [
                                        'id' => 'tanggal_laporan', 'name' => 'tanggal_laporan', 'nilai' => old('tanggal_laporan', today()->toDateString()),
                                        'max' => today()->toDateString(), 'wajib' => true, 'pintasan' => ['Hari ini' => 0, 'Kemarin' => -1, '2 hari lalu' => -2],
                                    ])
                                    <label class="pl-date pl-date--isian" for="jam_laporan">
                                        <span class="pl-date__icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg></span>
                                        <input class="pl-date__jam" type="time" id="jam_laporan" name="jam_laporan" value="{{ old('jam_laporan', now()->format('H:i')) }}" required data-kolab-awal>
                                        <span class="pl-date__pil">WIB</span>
                                    </label>
                                </div>
                                <input type="hidden" name="waktu_laporan" value="{{ old('waktu_laporan', now()->format('Y-m-d\TH:i')) }}">
                                <div class="pl-field-hint" id="waktu-laporan-hint">Terisi otomatis dengan waktu sekarang; ubah bila keluhan dilaporkan lebih awal.</div>
                            </div>
                            {{-- dipilih petugas, bukan otomatis dari akun yang menambahkan (akun pencatat tetap disimpan di created_by) --}}
                            @include('partials.combobox', [
                                'id' => 'cari-pemeriksa', 'name' => 'pemeriksa_id', 'label' => 'Pegawai pemeriksa', 'wajib' => $wajib,
                                'placeholder' => 'Ketik nama dokter atau perawat', 'terpilih' => old('pemeriksa_id'),
                                'opsi' => $pegawai->map(fn ($p) => ['id' => $p->id, 'nama' => $p->nama, 'sub' => $p->jabatan, 'grup' => $p->jabatan]),
                            ])
                            @break

                        @case('kondisi')
                            @include('laporan-kesehatan.partials.input-vital', ['wajib' => $wajib, 'lanjutan' => true])
                            @break

                        @case('keluhan')
                            <div class="pl-fields">
                                <div class="pl-field pl-field--wide">
                                    <label class="pl-field-label" for="keluhan">Keluhan{!! $wajib !!}</label>
                                    <textarea class="pl-input" id="keluhan" name="keluhan" required>{{ old('keluhan') }}</textarea>
                                </div>
                                @include('laporan-kesehatan.partials.input-obat', ['obat' => old('obat'), 'label' => 'Terapi dan obat', 'kelasLabel' => 'kb-grup-obat mb-3'])
                                <div class="pl-field pl-field--wide">
                                    <label class="pl-field-label" for="hasil_pemeriksaan">Hasil pemeriksaan</label>
                                    <textarea class="pl-input" id="hasil_pemeriksaan" name="hasil_pemeriksaan">{{ old('hasil_pemeriksaan') }}</textarea>
                                </div>
                                <div class="pl-field pl-field--wide">
                                    <label class="pl-field-label" for="keterangan">Keterangan <span class="text-muted font-normal">(opsional)</span></label>
                                    <textarea class="pl-input" id="keterangan" name="keterangan">{{ old('keterangan') }}</textarea>
                                </div>
                            </div>
                            @break

                        @case('lanjut')
                            <div class="pl-fields kb-lanjut">
                                @unless ($klb)
                                <fieldset class="pl-field">
                                    <legend class="mb-2">Tingkat keparahan{!! $wajib !!}</legend>
                                    <div class="pl-options">
                                        @foreach ($keparahan as [$s, $kelas, $ikon, $hari])
                                            <label class="pl-option kb-parah {{ $kelas }}">
                                                <input type="radio" name="status" value="{{ $s }}" data-hari-kontrol="{{ $hari }}" required @checked(old('status') === $s)>
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon }}"/></svg>{{ $s }}
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                                @endunless
                                @include('laporan-kesehatan.partials.input-kontrol', [
                                    'petunjuk' => $klb ? null : 'Terisi otomatis saat tingkat keparahan dipilih: Ringan 1 minggu, Sedang 3 hari, Berat besok. Bisa diubah atau dikosongkan.',
                                ])
                                @include('laporan-kesehatan.partials.input-rujukan', ['bawaan' => '0'])
                            </div>
                            @break
                    @endswitch
                </section>
            @endforeach

            <div class="pl-form-actions">
                <p class="pl-field-hint" role="status" data-petunjuk>{{ $bertahap ? 'Isi kolom bertanda * di atas untuk membuka bagian berikutnya.' : '' }}</p>
                <a href="{{ $kembali }}" class="pl-btn pl-btn-ghost" data-batal>Batal</a>
                <button type="submit" class="pl-btn pl-btn-primary" {{ $bertahap ? 'hidden disabled' : '' }}>Tambahkan keluhan</button>
            </div>
        </form>
    </main>

    @include('partials.konfirmasi', [
        'id' => 'konfirmasi-batal', 'nada' => 'secondary', 'ikon' => 'hapus', 'tautan' => $kembali,
        'judul' => 'Buang isian keluhan ini?', 'pesan' => 'Isian yang sudah diketik akan hilang dan tidak tersimpan.',
        'tombol' => 'Ya, buang isian', 'tombolTutup' => 'Lanjut mengisi',
    ])

    @include('partials.kolaborasi', [
        'form' => 'form-keluhan', 'kanal' => 'draf.'.($klb ? "klb-{$klb->id}" : 'keluhan-baru').".$draf", 'ubah' => true,
        'sekali' => true, 'selesai' => $kembali, 'draf' => $draf,
    ])

    <script>
        (() => {
            const form = document.getElementById('form-keluhan');
            const isian = () => new URLSearchParams(new FormData(form)).toString();
            let isianAwal = null;

            form.addEventListener('submit', () => {
                // [name=…]: id tombol kalender sama dengan name inputnya, jadi form.elements.tanggal_laporan mengembalikan dua elemen
                const tanggalLaporan = form.querySelector('input[name="tanggal_laporan"]').value;
                form.elements.waktu_laporan.value = `${tanggalLaporan}T${form.elements.jam_laporan.value}`;
            });

            // Tingkat keparahan mengisi tanggal kontrol otomatis lewat pintasan kalender, kecuali petugas sudah memilih / mengosongkan
            // tanggal sendiri atau menulis keterangan kontrol. Pilihan dari akun lain (pengisian bersama, isTrusted false) tidak mengisi
            // otomatis: tanggalnya ikut terkirim dari akun itu.
            const wadahKontrol = document.getElementById('tanggal_kontrol_selanjutnya').closest('[data-pilih-tanggal]');
            const nilaiKontrol = wadahKontrol.querySelector('.pl-date__nilai'), keteranganKontrol = document.getElementById('keterangan_kontrol');
            let kontrolOtomatis = '';
            form.addEventListener('change', (e) => {
                if (e.target.name !== 'status' || !e.isTrusted || keteranganKontrol.value || nilaiKontrol.value !== kontrolOtomatis) { return; }
                wadahKontrol.querySelector(`[data-pintas="${e.target.dataset.hariKontrol}"]`).click();
                kontrolOtomatis = nilaiKontrol.value;
                e.target.focus();
            });
            // Keterangan waktu dari saran ("Belum ditentukan", "3 bulan dari sekarang") menggantikan tanggal yang terisi otomatis, agar keduanya tidak bertentangan
            const saranKontrol = [...keteranganKontrol.list.options].map((o) => o.value.toLowerCase());
            keteranganKontrol.addEventListener('change', (e) => {
                if (!e.isTrusted || !kontrolOtomatis || nilaiKontrol.value !== kontrolOtomatis || !saranKontrol.includes(keteranganKontrol.value.trim().toLowerCase())) { return; }
                nilaiKontrol.value = kontrolOtomatis = '';
                nilaiKontrol.dispatchEvent(new Event('tanggal:setel'));
                nilaiKontrol.dispatchEvent(new Event('change', { bubbles: true }));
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
