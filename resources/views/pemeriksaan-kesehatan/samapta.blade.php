{{-- pemeriksaan-kesehatan/samapta.blade.php — Halaman input Samapta (2x per semester) dan pemeriksaan Lainnya (kolom = data yang dipilih saat dibuat) --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['judul' => $kegiatan->jenis === 'Samapta' ? 'Samapta' : $kegiatan->nama])
    <style>
        .smt-table { table-layout: fixed; }
        .smt-table td { padding: .5rem .4rem; height: 3.25rem; }
        .smt-table thead { position: sticky; top: 0; z-index: 1; }
        /* Kepala tabel tegas seperti Laporan Kesehatan: hijau tua + teks putih tebal */
        .smt-table thead th { padding: .375rem .5rem; line-height: 1.25; text-align: center; vertical-align: middle; background: var(--strong); color: var(--on-primary); font-weight: 600; font-size: max(14px, .875rem); border-bottom: 0; }
        .smt-table thead th small { display: block; font-weight: 400; font-size: max(12px, .75rem); opacity: .75; }
        .smt-table thead th[colspan] { border-bottom: 1px solid color-mix(in srgb, var(--on-primary) 30%, transparent); }
        .smt-table th.grp { border-left: 1px solid color-mix(in srgb, var(--on-primary) 30%, transparent); border-right: 1px solid color-mix(in srgb, var(--on-primary) 30%, transparent); }
        .smt-table td.c { text-align: center; }
        .smt-table td.nm { text-align: left; font-weight: 500; border-right: 1px solid var(--border); } /* sekat antara kolom nama dan kolom lain */
        .smt-table td.nm a { color: inherit; text-decoration: none; }
        .smt-table td.nm a:hover { text-decoration: underline; text-underline-offset: 3px; }
        .smt-table tbody tr { cursor: pointer; } /* klik baris = halaman detail taruna */
        /* Isian minimalis: latar lembut tanpa garis, garis hijau saat fokus; tanda vital lebih ringkas */
        .smt-in { box-sizing: border-box; display: block; width: 100%; height: 2.25rem; border: 1px solid transparent; border-radius: .625rem; background: var(--cloud); padding: 0 .625rem; font: inherit; color: var(--text); text-align: left; cursor: text; transition: background-color .15s, border-color .15s, box-shadow .15s; }
        select.smt-in { cursor: pointer; }
        /* Keluhan & terapi: tinggi isian membesar/mengecil mengikuti isi (maks ±6 baris lalu digulir) */
        textarea.smt-in { height: auto; min-height: 2.25rem; max-height: 9rem; padding: .4375rem .625rem; line-height: 1.35; resize: none; field-sizing: content; overflow-y: auto; }
        .smt-in.vital { height: 2rem; max-width: 5.5rem; margin: 0 auto; text-align: center; font-variant-numeric: tabular-nums; }
        .smt-in::placeholder { color: var(--neutral-400); }
        .smt-in:hover { border-color: var(--field-line); }
        .smt-in:focus-visible { outline: 0; background: var(--surface-card); border-color: var(--strong); box-shadow: 0 0 0 3px color-mix(in srgb, var(--strong) 18%, transparent); }
        .smt-in:disabled { background: transparent; color: var(--text-muted); cursor: not-allowed; }
        .smt-in[aria-invalid="true"] { border-color: var(--danger); background: var(--danger-wash); }
        .smt-in.vital-danger { color: var(--danger); font-weight: 700; }
        .smt-in.vital-warning { color: var(--tertiary-800); font-weight: 700; }
        .smt-penanda { width: 1.125rem; height: 1.125rem; flex: none; }
        #smt-kosong { display: none; }
        /* Semua kontrol di toolbar setinggi 2.75rem (cari, tanggal, segmen, tombol) */
        .pl-toolbar .pl-btn { height: 2.75rem; }
        .pl-toolbar .pl-segment { align-self: center; }
        .pl-toolbar .pl-search .pl-input { height: 2.75rem; }
        /* Informasi hari, tanggal, sesi (pengganti teks penjelasan di bawah judul) */
        .pk-info { display: flex; flex-wrap: wrap; width: fit-content; max-width: 100%; padding: .5rem; border-radius: var(--radius-card); background: var(--cloud); }
        .pk-info > div { display: flex; align-items: center; gap: .75rem; padding: .5rem 1.25rem; }
        .pk-info > div + div { border-left: 1px solid var(--border); }
        .pk-info__ikon { display: grid; place-items: center; width: 2.5rem; height: 2.5rem; flex: none; border-radius: 9999px; background: var(--surface-card); color: var(--link); }
        .pk-info__ikon svg { width: 1.25rem; height: 1.25rem; }
        .pk-info small { display: block; font: 400 max(12px, .75rem)/1.3 var(--font-sans); color: var(--text-muted); }
        .pk-info b { display: flex; align-items: center; gap: .5rem; font: 600 1rem/1.3 var(--font-sans); color: var(--heading); }
    </style>
</head>
<body class="overflow-x-hidden">

    @include('partials.sidebar')

    @php
        $selesai = $kegiatan->selesai();
        $kolom = $kegiatan->kolomHasil();
        $tambahan = $kegiatan->isianTambahan();
        // [inputmode, placeholder] isian tanda vital; keluhan & terapi berupa textarea
        $vital = ['tekanan_darah' => [null, '120/80'], 'nadi' => ['numeric', '80'], 'suhu' => ['decimal', '36,5'], 'saturasi' => ['numeric', '98'], 'pernapasan' => ['numeric', '20']];
        // lebar kolom (rem); kolom tanpa lebar (terapi, isian tambahan) berbagi sisa, minimal 16rem
        $lebar = ['tekanan_darah' => 6.5, 'nadi' => 5.25, 'suhu' => 5.25, 'saturasi' => 5.25, 'pernapasan' => 7.5, 'keluhan' => 16];
        $lebarMin = 13 + collect($kolom)->sum(fn ($k) => $lebar[$k] ?? 16) + 16 * count($tambahan);
    @endphp

    <main class="pl-main">

        {{-- Header --}}
        <header class="pl-page-head">
            <div>
                <a href="{{ route('pemeriksaan-kesehatan.index') }}" class="pl-back">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    Kembali
                </a>
                <h1 class="pl-page-title">{{ $kegiatan->nama }}</h1>
            </div>
        </header>

        <section class="pk-info" aria-label="Informasi pemeriksaan">
            <div>
                <span class="pk-info__ikon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg></span>
                <span><small>Hari ini</small><b>{{ today()->locale('id')->translatedFormat('l') }}</b></span>
            </div>
            <div>
                <span class="pk-info__ikon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg></span>
                <span><small>Tanggal</small><b>{{ today()->locale('id')->translatedFormat('d F Y') }}</b></span>
            </div>
            <div>
                <span class="pk-info__ikon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5"/></svg></span>
                <span><small>Periode {{ $kegiatan->jenis === 'Samapta' ? 'Samapta' : 'pemeriksaan' }}</small><b>{{ $kegiatan->labelRentang() }}</b></span>
            </div>
            <div>
                <span class="pk-info__ikon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg></span>
                <span><small>Status</small><b>{{ $selesai ? 'Selesai' : 'Berjalan' }}</b></span>
            </div>
        </section>

        @if (session('status'))
            <div class="pl-alert pl-alert-info" role="status" style="flex-direction: row; align-items: center; gap: .75rem">
                <svg class="w-6 h-6 flex-none" style="color: var(--link)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div class="pl-alert pl-alert-accent" role="alert" style="flex-direction: row; align-items: center; gap: .75rem">
                <svg class="w-6 h-6 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.008v.008H12v-.008Z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif
        @if ($selesai || auth()->user()->cannot('ubah-pemeriksaan'))
            <div class="pl-alert pl-alert-info" role="note" style="flex-direction: row; align-items: center; gap: .75rem">
                <svg class="w-6 h-6 flex-none" style="color: var(--link)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/></svg>
                <span>{{ $selesai ? 'Pemeriksaan ini sudah selesai. Hasilnya hanya bisa dilihat.' : 'Akun Anda hanya bisa melihat hasil pemeriksaan.' }}</span>
            </div>
        @endif

        <div class="pl-toolbar">
            <label class="pl-search">
                <span class="pl-sr">Cari nama taruna</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                <input id="smt-cari" type="search" class="pl-input" placeholder="Cari nama taruna">
            </label>
            {{-- Satu tingkat per tampilan; baris tingkat lain hanya disembunyikan, jadi isian yang belum disimpan tidak hilang saat pindah --}}
            <div class="pl-segment" id="smt-tingkat" role="group" aria-label="Pilih tingkat">
                @foreach ($taruna as $tingkat => $listTaruna)
                    <button type="button" data-tingkat="{{ $tingkat }}" aria-pressed="false">Tingkat {{ $tingkat }} <span class="ml-1.5 opacity-70 tabular-nums">{{ $listTaruna->count() }}</span></button>
                @endforeach
            </div>
            <div class="pl-segment" id="smt-filter" role="group" aria-label="Saring status pemeriksaan">
                <button type="button" class="chip" data-f="all"    aria-pressed="true">Semua</button>
                <button type="button" class="chip" data-f="belum"  aria-pressed="false">Belum diperiksa</button>
                <button type="button" class="chip" data-f="sudah"  aria-pressed="false">Sudah diperiksa</button>
            </div>
            <div class="flex flex-wrap items-center gap-3 ml-auto">
                    @if ($selesai)
                        <span class="pl-badge pl-badge-solid pl-badge-primary">Selesai</span>
                        @can('kelola-pemeriksaan')
                            <button type="button" class="pl-btn pl-btn-danger" data-konfirmasi="konfirmasi-hapus">Hapus pemeriksaan</button>
                        @endcan
                    @else
                        @can('kelola-pemeriksaan')
                            <button type="button" class="pl-btn pl-btn-secondary" data-konfirmasi="konfirmasi-selesai">
                                <svg class="w-[1.125rem] h-[1.125rem]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                Selesaikan pemeriksaan
                            </button>
                        @endcan
                        @can('ubah-pemeriksaan')
                            <button type="submit" form="form-smt" class="pl-btn pl-btn-primary">
                                <svg class="w-[1.125rem] h-[1.125rem]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 12.75l6 6 9-13.5"/></svg>
                                Simpan perubahan
                            </button>
                        @endcan
                    @endif
            </div>
        </div>

        {{-- Form tabel --}}
        <form id="form-smt" method="POST" action="{{ route('pemeriksaan-kesehatan.simpan', $kegiatan) }}" class="flex flex-col gap-3">
            @csrf

            <div class="pl-table-wrap max-h-[62vh]">
                <table class="pl-table smt-table" style="min-width: {{ $lebarMin }}rem">
                    {{-- lebar kolom di sini: table-layout fixed hanya membaca baris kepala pertama --}}
                    <colgroup>
                        <col style="width: 13rem">
                        @foreach ($kolom as $k)
                            <col @isset($lebar[$k]) style="width: {{ $lebar[$k] }}rem" @endisset>
                        @endforeach
                        @foreach ($tambahan as $label)
                            <col>
                        @endforeach
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            @foreach ($kolom as $k)
                                <th>{{ \App\Models\Pemeriksaan::LABEL_HASIL[$k][0] }}@if (\App\Models\Pemeriksaan::LABEL_HASIL[$k][1])<small>{{ \App\Models\Pemeriksaan::LABEL_HASIL[$k][1] }}</small>@endif</th>
                            @endforeach
                            @foreach ($tambahan as $label)
                                <th>{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody id="smt-isi">
                        @foreach ($taruna as $tingkat => $listTaruna)
                            @foreach ($listTaruna as $i => $t)
                                @php $h = old("data.{$t['id']}", $t['hasil']); $kunci = $selesai || auth()->user()->cannot('ubah-pemeriksaan'); @endphp
                                <tr data-nama="{{ strtolower($t['nama']) }}" data-tingkat="{{ $tingkat }}" data-info="{{ json_encode($t['info'] + ['nama' => $t['nama'], 'tingkat' => $t['tingkat']]) }}">
                                    <td class="nm">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('pemeriksaan-kesehatan.detail', [$kegiatan, $t['id']]) }}" class="truncate" data-detail>{{ $t['nama'] }}</a>
                                            {{-- centang = sudah diperiksa (diatur skrip) --}}
                                            <svg class="smt-penanda" data-status hidden style="color: var(--link)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Sudah diperiksa"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                        </div>
                                    </td>
                                    @foreach ($kolom as $k)
                                        @php $judulKolom = \App\Models\Pemeriksaan::LABEL_HASIL[$k][0].' '.$t['nama']; @endphp
                                        @isset($vital[$k])
                                            <td><input type="text" @if ($vital[$k][0]) inputmode="{{ $vital[$k][0] }}" @endif class="smt-in vital" data-k="{{ $k }}" name="data[{{ $t['id'] }}][{{ $k }}]" @disabled($kunci) @error("data.{$t['id']}.$k") aria-invalid="true" @enderror value="{{ $h[$k] }}" placeholder="{{ $vital[$k][1] }}" aria-label="{{ $judulKolom }}"></td>
                                        @else
                                            <td><textarea rows="1" class="smt-in" data-k="{{ $k }}" name="data[{{ $t['id'] }}][{{ $k }}]" maxlength="255" @disabled($kunci) @error("data.{$t['id']}.$k") aria-invalid="true" @enderror aria-label="{{ $judulKolom }}">{{ $h[$k] }}</textarea></td>
                                        @endisset
                                    @endforeach
                                    @foreach ($tambahan as $i => $label)
                                        <td><textarea rows="1" class="smt-in" data-k="tambahan.{{ $i }}" name="data[{{ $t['id'] }}][tambahan][{{ $i }}]" maxlength="255" @disabled($kunci) @error("data.{$t['id']}.tambahan.$i") aria-invalid="true" @enderror aria-label="{{ $label }} {{ $t['nama'] }}">{{ $h['tambahan'][$i] ?? '' }}</textarea></td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
                <p id="smt-kosong" class="text-center py-8 m-0 text-muted bg-white rounded-2xl mt-2">Tidak ada taruna yang cocok dengan pencarian atau filter.</p>
            </div>

            @can('riwayat-pemeriksaan')
            <div class="pl-form-actions !justify-start">
                <a href="{{ route('pemeriksaan-kesehatan.ekspor.pdf', $kegiatan) }}" class="pl-btn pl-btn-secondary" data-ekspor>Ekspor PDF</a>
                <a href="{{ route('pemeriksaan-kesehatan.ekspor.excel', $kegiatan) }}" class="pl-btn pl-btn-secondary" data-ekspor>Ekspor Excel (CSV)</a>
            </div>
            @endcan
        </form>

    </main>

    @if (! $selesai && auth()->user()->can('kelola-pemeriksaan'))
        @include('partials.konfirmasi', [
            'id' => 'konfirmasi-selesai', 'nada' => 'primary', 'ikon' => 'selesai',
            'aksi' => route('pemeriksaan-kesehatan.selesai', $kegiatan), 'metode' => 'PATCH',
            'judul' => 'Selesaikan pemeriksaan?',
            'pesan' => "Pemeriksaan {$kegiatan->nama} ditutup per hari ini dan hasilnya tidak bisa diubah lagi. Simpan dulu isian yang belum disimpan.",
            'tombol' => 'Ya, selesaikan',
        ])
    @endif

    @if ($selesai && auth()->user()->can('kelola-pemeriksaan'))
        @include('partials.konfirmasi', [
            'id' => 'konfirmasi-hapus', 'nada' => 'secondary', 'ikon' => 'hapus',
            'aksi' => route('pemeriksaan-kesehatan.destroy', $kegiatan), 'metode' => 'DELETE',
            'judul' => 'Hapus pemeriksaan?',
            'pesan' => "Pemeriksaan {$kegiatan->nama} beserta seluruh hasilnya dihapus permanen dan tidak bisa dikembalikan.",
            'tombol' => 'Ya, hapus',
        ])
    @endif

    <script>
        @include('pemeriksaan-kesehatan.partials.skrip-vital')
        (() => {
            const baris = [...document.querySelectorAll('#smt-isi tr[data-nama]')];
            const kosong = document.getElementById('smt-kosong');
            const form = document.getElementById('form-smt');
            const tombolTingkat = [...document.querySelectorAll('#smt-tingkat button')];
            // Tingkat awal: yang punya isian gagal validasi, lalu #tingkat-X (dibawa redirect setelah simpan), lalu tingkat pertama
            const tingkatSalah = document.querySelector('#smt-isi [aria-invalid="true"]')?.closest('tr').dataset.tingkat;
            const tingkatHash = decodeURIComponent(location.hash.replace('#tingkat-', ''));
            let tingkatAktif = tingkatSalah ?? (tombolTingkat.some((b) => b.dataset.tingkat === tingkatHash) ? tingkatHash : tombolTingkat[0]?.dataset.tingkat);
            let filterAktif = 'all';
            let kataKunci = '';

            function statusBaris(tr) {
                const ambil = (k) => tr.querySelector(`[data-k="${k}"]`).value.trim();
                const lengkap = @json($kegiatan->isianWajib()).every((k) => ambil(k) !== '');
                tr.querySelectorAll('.smt-in[data-k]').forEach(tandaiVital);
                tr.querySelector('[data-status]').hidden = !lengkap;
                return lengkap;
            }

            function perbarui() {
                let tampil = 0;
                baris.forEach((tr) => {
                    const lengkap = statusBaris(tr);

                    const cocokNama = tr.dataset.nama.includes(kataKunci);
                    const cocokFilter =
                        filterAktif === 'all' ||
                        (filterAktif === 'belum'  && !lengkap) ||
                        (filterAktif === 'sudah'  && lengkap);
                    const cocok = tr.dataset.tingkat === tingkatAktif && cocokNama && cocokFilter;
                    tr.hidden = !cocok;
                    if (cocok) tampil += 1;
                });
                kosong.style.display = tampil ? 'none' : 'block';
            }

            function pilihTingkat(tingkat) {
                tingkatAktif = tingkat;
                tombolTingkat.forEach((b) => b.setAttribute('aria-pressed', b.dataset.tingkat === tingkat ? 'true' : 'false'));
                // fragmen ikut ke URL redirect setelah simpan, jadi tetap di tingkat yang sama
                history.replaceState(null, '', `#tingkat-${tingkat}`);
                form.action = form.action.split('#')[0] + location.hash;
                perbarui();
            }

            document.getElementById('smt-tingkat').addEventListener('click', (e) => {
                const tombol = e.target.closest('button');
                if (tombol) pilihTingkat(tombol.dataset.tingkat);
            });

            let berubah = false; // ada isian yang belum disimpan
            document.getElementById('smt-isi').addEventListener('input', () => { berubah = true; perbarui(); });
            form.addEventListener('submit', () => { berubah = false; });
            // pengisian bersama: akun lain menyimpan isian yang sama (sudah tersinkron)
            form.addEventListener('kolaborasi:disimpan', () => { berubah = false; });
            document.querySelectorAll('[data-ekspor]').forEach((tautan) => {
                tautan.addEventListener('click', (e) => {
                    if (berubah && !confirm('Ada isian yang belum disimpan. Tinggalkan halaman ini?')) e.preventDefault();
                });
            });
            window.isianBerubah = () => berubah; // dipakai tautan popup ringkas taruna

            // cadangan untuk browser tanpa field-sizing: content (mis. Firefox): tinggi isian keluhan/terapi ikut isi
            if (!CSS.supports('field-sizing', 'content')) {
                const ukur = (t) => { t.style.height = 'auto'; t.style.height = `${t.scrollHeight + 2}px`; };
                document.querySelectorAll('textarea.smt-in').forEach(ukur);
                document.getElementById('smt-isi').addEventListener('input', (e) => { if (e.target.matches('textarea')) ukur(e.target); });
            }

            // Klik baris (selain isian & tombol aksi) membuka halaman detail taruna
            document.getElementById('smt-isi').addEventListener('click', (e) => {
                if (e.target.closest('input, textarea, select, button') || e.ctrlKey || e.metaKey) return;
                e.preventDefault();
                if (!berubah || confirm('Ada isian yang belum disimpan. Tinggalkan halaman ini?')) {
                    location.href = (e.target.closest('a') ?? e.target.closest('tr').querySelector('[data-detail]')).href;
                }
            });

            // Navigasi Enter antar input
            document.getElementById('smt-isi').addEventListener('keydown', (e) => {
                if (e.key !== 'Enter' || e.shiftKey || !e.target.matches('.smt-in')) return;
                e.preventDefault();
                const bisaDiisi = [...document.querySelectorAll('#smt-isi tr:not([hidden]) .smt-in:not(:disabled)')];
                const idx = bisaDiisi.indexOf(e.target);
                (bisaDiisi[idx + 1] || e.target).focus();
            });

            document.getElementById('smt-cari').addEventListener('input', (e) => {
                kataKunci = e.target.value.trim().toLowerCase();
                perbarui();
            });

            document.getElementById('smt-filter').addEventListener('click', (e) => {
                const tombol = e.target.closest('.chip');
                if (!tombol) return;
                filterAktif = tombol.dataset.f;
                document.querySelectorAll('#smt-filter .chip').forEach((b) => b.setAttribute('aria-pressed', b === tombol ? 'true' : 'false'));
                perbarui();
            });

            if (tingkatAktif) { pilihTingkat(tingkatAktif); } else { perbarui(); }
        })();
    </script>
    @include('pemeriksaan-kesehatan.partials.popup-taruna', ['isi' => 'smt-isi'])
    @include('partials.kolaborasi', [
        'form' => 'form-smt', 'kanal' => "rikkes.{$kegiatan->id}",
        'ubah' => ! $selesai && auth()->user()->can('ubah-pemeriksaan'),
    ])
</body>
</html>
