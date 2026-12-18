{{-- laporan-kesehatan/partials/input-rujukan.blade.php — perlu dirujuk ke luar poliklinik + tempat rujukannya (muncul hanya bila "Perlu", gaya .pl-rujukan di pulih.css).
     Pakai di dalam .pl-fields: @include('laporan-kesehatan.partials.input-rujukan', ['bawaan' => '0']); 'bawaan' = pilihan awal, kosong = petugas harus memilih sendiri. --}}
@php $rujuk = old('perlu_rujukan', $bawaan ?? null); @endphp
<fieldset class="pl-field">
    <legend class="mb-2">Perlu dirujuk di luar poliklinik?{!! $wajib !!}</legend>
    <div class="pl-options">
        <label class="pl-option"><input type="radio" name="perlu_rujukan" value="1" required @checked($rujuk === '1')>Perlu</label>
        <label class="pl-option"><input type="radio" name="perlu_rujukan" value="0" required @checked($rujuk === '0')>Tidak</label>
    </div>
</fieldset>
<div class="pl-field pl-rujukan">
    <label class="pl-field-label" for="tempat_rujukan">Tempat rujukan <span class="text-muted font-normal">(opsional)</span></label>
    <input class="pl-input" id="tempat_rujukan" name="tempat_rujukan" value="{{ old('tempat_rujukan') }}" maxlength="150" placeholder="Contoh: RSUD Kota Bogor" aria-describedby="tempat-rujukan-hint">
    <div class="pl-field-hint" id="tempat-rujukan-hint">Belum pasti? Kosongkan dulu, isi nanti dari tabel Riwayat Kontrol.</div>
</div>
