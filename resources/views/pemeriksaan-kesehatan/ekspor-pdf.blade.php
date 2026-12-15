<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pemeriksaan Kesehatan</title>
    <style>
        body { font-family: sans-serif; font-size: 8px; color: #232620; }
        h1 { font-size: 16px; margin: 0 0 3px; }
        p { margin: 0 0 8px; color: #55584f; }
        table { width: 100%; border-collapse: collapse; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #ccc; padding: 4px; text-align: left; vertical-align: top; }
        th { background: #146b5f; color: #fff; }
        th.c, td.c { text-align: center; }
        td.danger { color: #8a3620; font-weight: bold; }
        td.warning { color: #6b5400; font-weight: bold; }
        td.tanda-tangan { min-width: 90px; }
        .ttd { margin: 24px 0 0 auto; width: 220px; text-align: center; }
        .ttd .ruang { height: 45px; }
    </style>
</head>
<body>
    <h1>Pemeriksaan Kesehatan — {{ $kegiatan->nama }}</h1>
    <p>
        {{ $kegiatan->jenis }} ·
        @if ($kegiatan->jenis === 'MPTB')
            {{ \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('d F Y') }} · Sesi {{ $sesi }}
        @else
            Periode {{ $kegiatan->labelRentang() }}
        @endif
        · Dicetak {{ now()->locale('id')->translatedFormat('d F Y') }}
    </p>

    <table>
        <thead>
            <tr>
                <th style="width: 14%">Nama</th>
                @foreach ($kegiatan->kolomHasil() as $k)
                    @php [$judulKolom, , $satuan] = \App\Models\Pemeriksaan::LABEL_HASIL[$k]; @endphp
                    <th @class(['c' => $satuan])>{{ $judulKolom }}@if ($satuan)<br>{{ $satuan }}@endif</th>
                @endforeach
                @foreach ($kegiatan->isianTambahan() as $label)
                    <th>{{ $label }}</th>
                @endforeach
                <th style="width: 18%">Tanda tangan dokter penanggung jawab</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($baris as $barisTaruna)
                @php $hasil = $barisTaruna['hasil']; @endphp
                <tr>
                    <td>{{ $barisTaruna['taruna']->nama }}</td>
                    @foreach ($kegiatan->kolomHasil() as $k)
                        @if (isset(\App\Models\Pemeriksaan::RUJUKAN_VITAL[$k]))
                            @php $statusVital = \App\Models\Pemeriksaan::statusVital($k, $hasil?->$k); @endphp
                            <td @class(['c', 'danger' => $statusVital === 'danger', 'warning' => $statusVital === 'warning'])>{{ $hasil?->$k !== null ? str_replace('.', ',', $hasil->$k) : '-' }}</td>
                        @else
                            <td>{{ $hasil?->$k ?: '-' }}</td>
                        @endif
                    @endforeach
                    @foreach ($kegiatan->isianTambahan() as $label)
                        <td>{{ $hasil?->tambahan[$label] ?? '-' }}</td>
                    @endforeach
                    <td class="tanda-tangan">&nbsp;</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="ttd">
        <div>Dokter Penanggung Jawab</div>
        <div class="ruang"></div>
        <div>( ______________________________ )</div>
    </div>
</body>
</html>
