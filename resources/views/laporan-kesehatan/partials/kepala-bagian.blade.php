{{-- laporan-kesehatan/partials/kepala-bagian.blade.php — kepala satu bagian formulir Tambah keluhan: nomor, judul, penjelasan, dan logo "Lengkap" beranimasi.
     Pakai di dalam <section data-bagian>: @include('laporan-kesehatan.partials.kepala-bagian', ['kunci' => 'umum', 'nomor' => 1, 'judul' => '...', 'penjelasan' => '...'])
     Logo tampil saat bagian lengkap; animasinya dijalankan skrip partial formulir-berjenjang. --}}
@php
    // pathLength disamakan supaya animasi goresan pas untuk semua panjang garis
    $logoBagian = [
        'umum' => ['M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z', 'M4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z'],
        'kondisi' => ['M12 20.25s9-4.78 9-12c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12Z', 'M6.5 11.25h2.6l1.4-3 2.6 6 1.5-3h2.9'],
        'keluhan' => ['M9 4.5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-12a2 2 0 0 0-2-2h-2', 'M10 3h4a1 1 0 0 1 1 1v1a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z', 'm8.75 13.25 2.25 2.25 4.25-4.5'],
        'lanjut' => ['M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25A2.25 2.25 0 0 1 18.75 21H5.25A2.25 2.25 0 0 1 3 18.75Z', 'M6.75 3v2.25M17.25 3v2.25M3 9.5h18', 'm9 15 2.25 2.25L15.25 13'],
    ][$kunci];
    $warnaSerpih = ['var(--secondary-500)', 'var(--tertiary-500)', 'var(--primary-400)', 'var(--secondary-300)'];
@endphp
<div class="kb-kepala">
    <span class="kb-no" aria-hidden="true">{{ $nomor }}</span>
    <div class="pl-panel__head">
        <h2 class="pl-panel__title" id="judul-{{ $kunci }}">{{ $judul }}</h2>
        <p class="pl-panel__sub">{{ $penjelasan }}</p>
    </div>
    <span class="kb-selesai">
        <span class="kb-selesai__logo" aria-hidden="true">
            @foreach (range(0, 11) as $i)
                <i class="kb-serpih" style="--x: {{ round(cos(deg2rad($i * 30)) * 4, 2) }}rem; --y: {{ round(sin(deg2rad($i * 30)) * 4, 2) }}rem; --r: {{ $i * 75 }}deg; --w: {{ $warnaSerpih[$i % 4] }}"></i>
            @endforeach
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">@foreach ($logoBagian as $i => $d)<path pathLength="12" style="--urut: {{ $i }}" d="{{ $d }}"/>@endforeach</svg>
        </span>
        <span class="kb-selesai__teks">Lengkap</span>
    </span>
</div>
