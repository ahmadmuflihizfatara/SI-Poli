{{-- laporan-kesehatan/partials/input-kontrol.blade.php — jadwal kontrol selanjutnya: tanggal + keterangan, keduanya opsional.
     Pakai di dalam .pl-fields: @include('laporan-kesehatan.partials.input-kontrol', ['petunjuk' => '...']) --}}
<div class="pl-field">
    <label class="pl-field-label" for="tanggal_kontrol_selanjutnya">Tanggal kontrol selanjutnya <span class="text-muted font-normal">(opsional)</span></label>
    {{-- wajib ditulis eksplisit: halaman induk punya $wajib sendiri (tanda *) yang ikut terwaris --}}
    @include('partials.pilih-tanggal', [
        'id' => 'tanggal_kontrol_selanjutnya', 'name' => 'tanggal_kontrol_selanjutnya', 'nilai' => old('tanggal_kontrol_selanjutnya'), 'gaya' => 'tombol',
        'min' => today()->toDateString(), 'wajib' => false, 'bisaKosong' => true, 'pintasan' => \App\Models\Keluhan::PINTASAN_KONTROL,
    ])
    @isset($petunjuk)
        <div class="pl-field-hint">{{ $petunjuk }}</div>
    @endisset
</div>
<div class="pl-field pl-field--wide">
    <label class="pl-field-label" for="keterangan_kontrol">Keterangan kontrol <span class="text-muted font-normal">(opsional)</span></label>
    <input class="pl-input" id="keterangan_kontrol" name="keterangan_kontrol" value="{{ old('keterangan_kontrol') }}" maxlength="150" list="saran-keterangan-kontrol" placeholder="Contoh: Belum ditentukan, 3 bulan dari sekarang" aria-describedby="keterangan-kontrol-hint">
    <datalist id="saran-keterangan-kontrol">
        @foreach (\App\Models\Keluhan::SARAN_KETERANGAN_KONTROL as $saran)
            <option value="{{ $saran }}"></option>
        @endforeach
    </datalist>
    <div class="pl-field-hint" id="keterangan-kontrol-hint">Isi bila tanggalnya belum pasti. Tanpa tanggal, taruna tidak masuk daftar kontrol harian Telegram.</div>
</div>
