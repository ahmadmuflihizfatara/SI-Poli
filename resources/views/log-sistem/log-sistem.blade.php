{{-- log-sistem/log-sistem.blade.php — tata letak "Log sistem" design system Pagi (warna palet aplikasi). Khusus admin (route can:admin).
     Tabel mengikuti tabel Laporan Kesehatan / Data Taruna (kepala hijau tua); sebaran 7 hari = batang bertumpuk per aksi. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['judul' => 'Log Sistem'])
    <style>
        .lg th { padding: .75rem .625rem; position: sticky; top: 0; z-index: 1; background: var(--strong); color: var(--on-primary); font-weight: 600; font-size: max(14px, .875rem); border-bottom: 0; }
        .lg td { padding: .625rem; }
        .lg td small { margin-top: .125rem; }
        .lg-pesan { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-width: 16rem; }
        .lg-sumber { display: inline-flex; flex-direction: column; padding: .25rem .75rem; border-radius: .75rem; background: var(--cloud); line-height: 1.3; white-space: nowrap; }
        .lg-sumber b { font-weight: 500; color: var(--heading); }
        .pl-toolbar .pl-btn { height: 2.75rem; }

        /* Sebaran: satu kolom per hari, batang bertumpuk Tambah/Edit/Hapus setinggi jumlahnya, angka total di atas */
        .lg-grafik { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: .75rem; height: 12rem; }
        .lg-hari { display: flex; flex-direction: column; align-items: center; gap: .5rem; min-width: 0; height: 100%; }
        .lg-kolom { flex: 1; width: 100%; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: .375rem; border-radius: .75rem; transition: background-color .15s; }
        .lg-hari:hover .lg-kolom { background: color-mix(in srgb, var(--surface-card) 60%, transparent); }
        .lg-jumlah { font: 600 max(13px, .8125rem)/1 var(--font-sans); color: var(--heading); font-variant-numeric: tabular-nums; }
        .lg-jumlah.is-nol { color: var(--neutral-400); font-weight: 500; }
        .lg-batang { width: min(2.5rem, 70%); min-height: .25rem; display: flex; flex-direction: column-reverse; overflow: hidden; border-radius: .625rem .625rem .25rem .25rem; background: var(--neutral-200); transform-origin: bottom; }
        .lg-batang span { display: block; }
        .lg-label { display: flex; flex-direction: column; align-items: center; padding: .25rem .5rem; border-radius: .625rem; font: 500 max(12px, .75rem)/1.2 var(--font-sans); color: var(--text-muted); }
        .lg-label small { font-size: max(11px, .6875rem); font-weight: 400; }
        .lg-hari.is-hari-ini .lg-label { background: var(--strong); color: var(--on-primary); }
        @media (prefers-reduced-motion: no-preference) {
            .lg-batang { animation: lg-tumbuh .6s cubic-bezier(.2, .7, .2, 1) both; animation-delay: calc(var(--i) * 60ms); }
        }
        @keyframes lg-tumbuh { from { transform: scaleY(0); } }
    </style>
</head>
<body class="overflow-x-hidden">

    @include('partials.sidebar')

    @php
        $aksiLog = \App\Http\Controllers\LogController::AKSI;
        $peran = \App\Http\Controllers\LogController::PENGGUNA;
        $formatSumber = fn (string $s) => \App\Http\Controllers\LogController::formatSumber($s);

        // Sebaran 7 hari: total per hari & per aksi, tinggi batang relatif ke hari tersibuk
        $totalHari = array_map(fn (...$n) => array_sum($n), ...array_values($sebaran));
        $maks = max(1, ...$totalHari);
        $totalAksi = array_map('array_sum', $sebaran);

        $kolom = [['Waktu', 8.5, false], ['Aksi', 6.5, true], ['Sumber Daya', 12, false], ['Pengguna', 11, false], ['Pesan', null, false], ['Tindakan', 6, true]];
        $adaFilter = array_filter($filter, fn ($v) => $v !== null && $v !== '' && $v !== []);
    @endphp

    <main class="pl-main">

        <header class="pl-page-head">
            <div>
                <h1 class="pl-page-title">Log Sistem</h1>
                <p class="pl-page-sub">Seluruh perubahan data yang tercatat di sistem informasi</p>
            </div>
        </header>

        <section aria-label="Ringkasan log" class="pl-row !items-stretch">
            <div class="grid gap-4" style="flex: 1 1 16rem">
                <div class="pl-stat">
                    <h2 class="pl-stat__label">Total Log</h2>
                    <p class="pl-stat__value">{{ $total }}</p>
                </div>
                <div class="pl-stat">
                    <h2 class="pl-stat__label">Log Hari Ini</h2>
                    <p class="pl-stat__value">{{ $hariIni }}</p>
                </div>
            </div>
            <div class="pl-panel" style="flex: 2 1 30rem">
                <div class="pl-section__head !items-start">
                    <div class="pl-panel__head">
                        <h2 class="pl-panel__title">Sebaran Log</h2>
                        <p class="pl-panel__sub">7 hari terakhir · {{ array_sum($totalHari) }} aktivitas</p>
                    </div>
                    <ul class="pl-legend">
                        @foreach ($aksiLog as $aksi => $w)
                            <li style="--ring: {{ $w }}">{{ $aksi }} <b class="tabular-nums">{{ $totalAksi[$aksi] }}</b></li>
                        @endforeach
                    </ul>
                </div>
                <div class="lg-grafik" role="img"
                    aria-label="@foreach ($hari as $i => $d){{ $d->locale('id')->translatedFormat('l d F') }}: {{ $totalHari[$i] }} log ({{ collect($aksiLog)->keys()->map(fn ($a) => $a.' '.$sebaran[$a][$i])->implode(', ') }}). @endforeach">
                    @foreach ($hari as $i => $d)
                        <div @class(['lg-hari', 'is-hari-ini' => $d->isToday()])
                            title="{{ collect($aksiLog)->keys()->map(fn ($a) => $a.': '.$sebaran[$a][$i])->prepend($d->locale('id')->translatedFormat('l, d F'))->implode("\n") }}">
                            <div class="lg-kolom" aria-hidden="true">
                                <b @class(['lg-jumlah', 'is-nol' => ! $totalHari[$i]])>{{ $totalHari[$i] }}</b>
                                <div class="lg-batang" style="--i: {{ $i }}; height: calc((100% - 1.5rem) * {{ round($totalHari[$i] / $maks, 3) }})">
                                    @foreach ($aksiLog as $aksi => $w)
                                        @if ($sebaran[$aksi][$i])<span style="flex: {{ $sebaran[$aksi][$i] }}; background: {{ $w }}"></span>@endif
                                    @endforeach
                                </div>
                            </div>
                            <span class="lg-label" aria-hidden="true">{{ $d->isToday() ? 'Hari ini' : $d->locale('id')->translatedFormat('D') }}<small>{{ $d->format('d/m') }}</small></span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <form method="GET" action="{{ route('log.index') }}" class="pl-toolbar">
            <label class="pl-search">
                <span class="pl-sr">Cari isi pesan log</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" class="pl-input" placeholder="Cari nama taruna, akun, atau isi pesan...">
            </label>
            <select name="waktu" aria-label="Filter waktu" onchange="this.form.submit()" class="pl-input pl-input--pill !w-auto min-w-[10rem]">
                <option value="">Semua waktu</option>
                @foreach (\App\Http\Controllers\LogController::WAKTU as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(($filter['waktu'] ?? '') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            @include('partials.saring', ['kunci' => 'aksi', 'label' => 'Aksi', 'opsi' => array_combine(array_keys($aksiLog), array_keys($aksiLog)), 'warna' => $aksiLog, 'terpilih' => $filter['aksi'] ?? []])
            @include('partials.saring', ['kunci' => 'sumber', 'label' => 'Sumber daya', 'terpilih' => $filter['sumber'] ?? [],
                'opsi' => $sumberDaya->mapWithKeys(fn ($s) => [$s => implode(' · ', array_filter($formatSumber($s)))])->all()])
            @include('partials.saring', ['kunci' => 'pengguna', 'label' => 'Pengguna', 'opsi' => $peran, 'terpilih' => $filter['pengguna'] ?? []])
            @include('partials.reset-saring', ['url' => route('log.index'), 'aktif' => (bool) $adaFilter])
            <noscript><button type="submit" class="pl-btn pl-btn-secondary pl-btn-sm">Terapkan</button></noscript>
        </form>

        <div class="pl-table-wrap max-h-[70vh]">
            <table class="pl-table lg">
                <colgroup>
                    @foreach ($kolom as [, $lebar])
                        <col @if ($lebar) style="width: {{ $lebar }}rem" @endif>
                    @endforeach
                </colgroup>
                <thead>
                    <tr>
                        @foreach ($kolom as [$judul, , $tengah])
                            <th scope="col" @class(['c' => $tengah])>{{ $judul }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($log as $l)
                        @php [$menu, $bagian] = $formatSumber($l->sumber_daya); @endphp
                        <tr>
                            <td class="tabular-nums whitespace-nowrap">
                                <b>{{ $l->created_at->locale('id')->translatedFormat('d M Y') }}</b>
                                <small>{{ $l->created_at->format('H:i:s') }}</small>
                            </td>
                            <td class="c"><span class="pl-badge" style="--ring: {{ $aksiLog[$l->aksi] ?? 'var(--neutral-400)' }}">{{ $l->aksi }}</span></td>
                            <td>
                                <span class="lg-sumber"><b>{{ $menu }}</b>@if ($bagian)<small>{{ $bagian }}</small>@endif</span>
                            </td>
                            <td>
                                <b>{{ $l->user?->name ?? 'Pengguna dihapus' }}</b>
                                <small>{{ $peran[$l->user?->role] ?? '-' }}</small>
                            </td>
                            <td><span class="lg-pesan" title="{{ $l->pesan }}">{{ $l->pesan }}</span></td>
                            <td class="c">
                                <a href="{{ route('log.show', $l) }}" class="pl-icon-btn" aria-label="Detail log" title="Detail log">
                                    <svg class="w-[1.125rem] h-[1.125rem]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($kolom) }}" class="c !py-8 text-muted">{{ $adaFilter ? 'Tidak ada log yang cocok dengan filter.' : 'Belum ada log aktivitas.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pl-table-foot">
            @include('laporan-kesehatan.partials.zoom-tabel')
            @include('partials.halaman', ['data' => $log])
        </div>
    </main>

</body>
</html>
