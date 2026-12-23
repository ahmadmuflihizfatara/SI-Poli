{{-- laporan-kesehatan/partials/input-keparahan.blade.php — pilihan tingkat keparahan (Ringan/Sedang/Berat, gaya .pl-parah di pulih.css) untuk Tambah keluhan dan popup Ubah Tingkat Keparahan.
     Pakai: @include('laporan-kesehatan.partials.input-keparahan', ['wajib' => $wajib, 'terpilih' => 'Sedang']) --}}
@php
    // [tingkat, kelas warna, ikon, hari kontrol yang diisi otomatis di Tambah keluhan (harus ada di Keluhan::PINTASAN_KONTROL)]
    $keparahan = [
        ['Ringan', 'pl-parah--ringan', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 7],
        ['Sedang', 'pl-parah--sedang', 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z', 3],
        ['Berat', 'pl-parah--berat', 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z', 1],
    ];
@endphp
<fieldset class="pl-field">
    <legend class="mb-2">Tingkat keparahan{!! $wajib !!}</legend>
    <div class="pl-options">
        @foreach ($keparahan as [$s, $kelas, $ikon, $hari])
            <label class="pl-option pl-parah {{ $kelas }}">
                <input type="radio" name="status" value="{{ $s }}" data-hari-kontrol="{{ $hari }}" required @checked($terpilih === $s)>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon }}"/></svg>{{ $s }}
            </label>
        @endforeach
    </div>
</fieldset>
