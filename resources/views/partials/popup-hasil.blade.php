{{-- partials/popup-hasil.blade.php — popup hasil aksi beranimasi, terbuka sekali dari flash session 'popup' (diikutkan partials.sidebar, jadi berlaku di semua halaman).
     Controller: ->with('popup', ['judul' => '...', 'pesan' => '...', 'nada' => 'sukses'|'hapus'|'gagal'|'keluhan'|'kontrol'|'sembuh'|'ringan'|'sedang'|'berat', 'tombol' => 'opsional']).
     sukses: lingkaran & centang tergambar, cincin berdenyut, serpihan warna memancar.
     hapus (hapus data, nonaktifkan akun): tanda minus merah tergambar, ikon bergoyang, serpihan merah.
     gagal (ditolak sistem): silang merah tergambar dua goresan, kartu menggeleng, dua cincin merah berdenyut, tanpa serpihan.
     keluhan (keluhan baru): papan klip jatuh memantul, tulisannya tergores, tanda plus koral muncul di pojok; efek tanda plus melayang naik,
     cincin emas berdenyut, serpihan memancar, dan konfeti berjatuhan.
     kontrol (catat kontrol): hati koral tergambar lalu berdetak; efek garis EKG berjalan melintasi kartu.
     sembuh (nyatakan sembuh): perisai terisi hijau & centang putih; efek sinar emas berputar dan konfeti berjatuhan.
     ringan / sedang / berat (ubah tingkat keparahan, ikon sama dengan penanda tingkatnya):
       ringan = centang hijau bernapas pelan, gelembung hijau melayang naik; sedang = tanda seru kuning berayun, radar kuning menyapu;
       berat = segitiga merah berdenyut cepat, lampu sirene berputar, kartu bergetar dan berpendar merah.
     'ke' => url: menutup popup pindah ke url itu (dipakai errors/minimal). Gaya .pl-sukses di pulih.css. --}}
@php
    $nada ??= 'sukses';
    $warna = match ($nada) {
        'hapus' => ['var(--danger)', 'var(--secondary-300)', 'var(--neutral-400)'],
        'gagal', 'kontrol', 'sembuh', 'ringan', 'sedang', 'berat' => [],
        default => ['var(--primary-700)', 'var(--primary-400)', 'var(--tertiary-500)', 'var(--secondary-300)'],
    };
    $goresan = match ($nada) {
        'hapus' => ['M8 12h8'],
        'gagal' => ['m8.5 8.5 7 7', 'm15.5 8.5-7 7'],
        default => ['m7.5 12.5 3 3 6-6'],
    };
    // logo aksi medis: [kelas, path]; pathLength disamakan supaya animasi goresan .pl-sukses (dash 13) pas untuk semua panjang garis
    $logo = [
        'keluhan' => [
            ['papan', 'M9 4.5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4.5M15 4.5h2a2 2 0 0 1 2 2v5'],
            ['papan', 'M10 3h4a1 1 0 0 1 1 1v1a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z'],
            ['tulis', 'M8.5 10h7'],
            ['tulis', 'M8.5 13.5H12'],
            ['plus', 'M17.5 14.5v6'],
            ['plus', 'M14.5 17.5h6'],
        ],
        'kontrol' => [
            ['hati', 'M12 20.25s9-4.78 9-12c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12Z'],
            ['detak', 'M6.5 11.25h2.6l1.4-3 2.6 6 1.5-3h2.9'],
        ],
        'sembuh' => [
            ['perisai', 'M12 2.714A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z'],
            ['centang', 'M9 12.75 11.25 15 15 9.75'],
        ],
        'ringan' => [['garis', 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'], ['isi', 'M9 12.75 11.25 15 15 9.75']],
        'sedang' => [['garis', 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'], ['isi', 'M12 7.75v5'], ['isi', 'M12 16h.01']],
        'berat' => [
            ['garis', 'M2.697 16.126c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126Z'],
            ['isi', 'M12 9v3.75'], ['isi', 'M12 15.75h.01'],
        ],
    ][$nada] ?? null;
    $warnaKonfeti = ['var(--primary-700)', 'var(--tertiary-500)', 'var(--secondary-500)', 'var(--primary-400)', 'var(--secondary-300)'];
@endphp
<dialog id="popup-hasil" @class(['pl-dialog pl-sukses', "pl-sukses--$nada" => $nada !== 'sukses']) @if ($nada === 'gagal') role="alertdialog" @endif aria-labelledby="popup-hasil-judul" aria-describedby="popup-hasil-pesan" data-ke="{{ $ke ?? '' }}">
    <div class="pl-dialog__body">
        <span class="pl-sukses__ikon" aria-hidden="true">
            @foreach ($warna ? range(0, 11) : [] as $i)
                @php $sudut = deg2rad($i * 30); @endphp
                <i class="pl-sukses__serpih" style="--x: {{ round(cos($sudut) * 4.5, 2) }}rem; --y: {{ round(sin($sudut) * 4.5, 2) }}rem; --r: {{ $i * 75 }}deg; --w: {{ $warna[$i % count($warna)] }}"></i>
            @endforeach
            @switch ($nada)
                @case ('keluhan')
                    @foreach ([[-4.5, 0, 1], [-2.75, .3, .7], [-.5, .12, .85], [2, .4, .65], [4.25, .18, 1], [5.5, .5, .7]] as [$x, $tunda, $skala])
                        <i class="pl-efek-plus" style="--x: {{ $x }}rem; --t: {{ $tunda }}s; --s: {{ $skala }}"></i>
                    @endforeach
                    @break
                @case ('kontrol')
                    <svg class="pl-efek-ekg" viewBox="0 0 416 80" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path pathLength="100" d="M0 40h52l8-12 10 12h14l8 10 14-44 16 62 10-28h152l8-12 10 12h14l8 10 14-44 16 62 10-28h52"/></svg>
                    @break
                @case ('sembuh')
                    <i class="pl-efek-sinar"></i>
                    @break
                @case ('ringan')
                    @foreach ([[-8.5, .2, 1], [-6, .9, .6], [-3.75, 0, .8], [-1.25, .6, .5], [1.5, .25, .7], [4, .8, 1], [6.25, .1, .55], [8.5, .55, .85]] as [$x, $tunda, $skala])
                        <i class="pl-efek-gelembung" style="--x: {{ $x }}rem; --t: {{ $tunda }}s; --s: {{ $skala }}"></i>
                    @endforeach
                    @break
                @case ('sedang')
                    <i class="pl-efek-radar"></i>
                    @break
                @case ('berat')
                    <i class="pl-efek-sirene"></i>
                    @break
            @endswitch
            @foreach (in_array($nada, ['keluhan', 'sembuh'], true) ? range(0, 23) : [] as $i)
                <i class="pl-efek-konfeti" style="--x: {{ round(-12.5 + $i * 25 / 23, 2) }}rem; --t: {{ round(($i * 7 % 24) / 24 * .7, 2) }}s; --r: {{ ($i % 2 ? -1 : 1) * (360 + $i * 40) }}deg; --w: {{ $warnaKonfeti[$i % count($warnaKonfeti)] }}"></i>
            @endforeach
            @if ($logo)
                <svg class="pl-sukses__logo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">@foreach ($logo as [$kelas, $d])<path class="{{ $kelas }}" pathLength="12" d="{{ $d }}"/>@endforeach</svg>
            @else
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/>@foreach ($goresan as $d)<path d="{{ $d }}"/>@endforeach</svg>
            @endif
        </span>
        <div>
            <h2 id="popup-hasil-judul" class="pl-dialog__title">{{ $judul }}</h2>
            <p id="popup-hasil-pesan" class="pl-dialog__text">{{ $pesan }}</p>
        </div>
        <div class="pl-dialog__actions">
            <button type="button" class="pl-btn pl-btn-primary" data-tutup autofocus>{{ $tombol ?? 'Oke, mengerti' }}</button>
        </div>
    </div>
</dialog>
<script>
    (() => {
        const popup = document.getElementById('popup-hasil');
        popup.showModal();
        popup.querySelector('[data-tutup]').addEventListener('click', () => popup.close());
        popup.addEventListener('click', (e) => { if (e.target === popup) { popup.close(); } });
        popup.addEventListener('close', () => { if (popup.dataset.ke) { location.replace(popup.dataset.ke); } });
    })();
</script>
