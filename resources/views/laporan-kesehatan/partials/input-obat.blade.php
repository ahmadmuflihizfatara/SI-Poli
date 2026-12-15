{{-- laporan-kesehatan/partials/input-obat.blade.php — isian terapi terstruktur: satu baris per obat (terapi/obat, aturan pakai, waktu minum).
     Pakai: @include('laporan-kesehatan.partials.input-obat', ['obat' => old('obat', $keluhan->daftarObat()), 'label' => '...', 'wajib' => $wajib])
     'label' = judul kelompok tanpa tanda wajib; bintang ada di kolom terapi/obat. 'kelasLabel' opsional untuk gaya legend (bawaan: label isian biasa). --}}
@php
    $obat = array_values($obat ?: [[]]);
    // [kunci, label, placeholder, wajib]
    $bagianObat = [
        ['nama', 'Terapi/obat yang diberikan', 'Paracetamol 500 mg', true],
        ['aturan', 'Aturan pakai', '3×1', false],
    ];
@endphp

<fieldset class="pl-field pl-field--wide">
    <legend class="{{ $kelasLabel ?? 'mb-2' }}">{{ $label }}</legend>
    <div class="flex flex-col gap-3" id="daftar-obat">
        @foreach ($obat as $i => $o)
            @include('laporan-kesehatan.partials.baris-obat', ['i' => $i, 'o' => $o])
        @endforeach
    </div>
    <button type="button" class="pl-btn pl-btn-ghost self-start" id="tambah-obat">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
        Tambah terapi/obat
    </button>
</fieldset>

<template id="templat-obat">
    @include('laporan-kesehatan.partials.baris-obat', ['i' => '__i__', 'o' => []])
</template>

{{-- Saran nama obat yang sering dipakai: satu daftar bergaya combobox, dipindah ke bawah kolom terapi/obat yang sedang diisi.
     Teks bebas tetap boleh; daftar hanya mempercepat isian. --}}
<ul class="pl-combo__list" id="saran-obat" role="listbox" aria-label="Obat yang sering dipakai" style="min-width: min(18rem, 80vw)" hidden>
    <li class="pl-combo__grup" role="presentation">Sering dipakai</li>
    @foreach (\App\Models\Keluhan::obatSering() as $namaObat => $jumlahObat)
        <li role="option" id="saran-obat-{{ $loop->index }}" aria-selected="false" data-nama="{{ $namaObat }}">
            <span aria-hidden="true"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7ZM8.5 8.5l7 7"/></svg></span>
            <span><b>{{ $namaObat }}</b><small>Dicatat {{ $jumlahObat }}×</small></span>
        </li>
    @endforeach
</ul>

<script>
    // Saran obat: ketik untuk menyaring, panah atas/bawah + Enter memilih, Escape menutup. Baris obat baru ikut (delegasi event).
    (() => {
        const daftarSaran = document.getElementById('saran-obat'), opsi = [...daftarSaran.querySelectorAll('[role="option"]')];
        if (!opsi.length) { return; }
        let isian = null, aktif = -1;
        const terlihat = () => opsi.filter((o) => !o.hidden);
        const tandai = (i) => {
            const v = terlihat();
            aktif = Math.max(-1, Math.min(i, v.length - 1));
            v.forEach((o, k) => o.classList.toggle('aktif', k === aktif));
            if (v[aktif]) { isian.setAttribute('aria-activedescendant', v[aktif].id); v[aktif].scrollIntoView({ block: 'nearest' }); } else { isian?.removeAttribute('aria-activedescendant'); }
        };
        const tutup = () => { daftarSaran.hidden = true; isian?.setAttribute('aria-expanded', 'false'); tandai(-1); };
        const saring = () => {
            const q = isian.value.trim().toLowerCase();
            opsi.forEach((o) => {
                const nama = o.dataset.nama, i = q ? nama.toLowerCase().indexOf(q) : 0;
                o.hidden = i < 0 || nama.toLowerCase() === q; // yang sudah persis diketik tidak perlu disarankan
                const b = o.querySelector('b');
                b.replaceChildren(...(q && i >= 0 ? [nama.slice(0, i), Object.assign(document.createElement('mark'), { textContent: nama.slice(i, i + q.length) }), nama.slice(i + q.length)] : [nama]));
            });
            // tidak ada yang cocok = daftar disembunyikan; nama obat baru tetap boleh diketik
            daftarSaran.hidden = !terlihat().length;
            isian.setAttribute('aria-expanded', String(!daftarSaran.hidden));
            tandai(q ? 0 : -1);
        };
        const pilih = (o) => {
            isian.value = o.dataset.nama;
            isian.dispatchEvent(new Event('input', { bubbles: true })); // pengisian bersama & penanda perubahan ikut tahu
            tutup();
            isian.closest('[data-kolom-obat]')?.querySelector('input[name$="[aturan]"]')?.focus();
        };
        document.addEventListener('focusin', (e) => {
            if (!e.target.matches('[data-saran-obat]')) { return; }
            isian = e.target;
            isian.after(daftarSaran);
            saring();
        });
        document.addEventListener('input', (e) => { if (e.target === isian && e.isTrusted) { saring(); } });
        document.addEventListener('focusout', (e) => { if (e.target === isian) { tutup(); } });
        document.addEventListener('keydown', (e) => {
            if (e.target !== isian) { return; }
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (daftarSaran.hidden) { saring(); } else { tandai(aktif + (e.key === 'ArrowDown' ? 1 : -1)); }
            } else if (e.key === 'Enter' && !daftarSaran.hidden && terlihat()[aktif]) {
                e.preventDefault();
                pilih(terlihat()[aktif]);
            } else if (e.key === 'Escape' && !daftarSaran.hidden) {
                e.preventDefault();
                e.stopPropagation();
                tutup();
            }
        });
        // mousedown dicegah supaya isian tidak blur (dan daftar tertutup) sebelum klik terbaca
        daftarSaran.addEventListener('mousedown', (e) => e.preventDefault());
        daftarSaran.addEventListener('click', (e) => { const o = e.target.closest('[role="option"]'); if (o) { pilih(o); } });
    })();
</script>

<script>
    (() => {
        const daftar = document.getElementById('daftar-obat'), templat = document.getElementById('templat-obat');
        const tambah = (i) => daftar.insertAdjacentHTML('beforeend', templat.innerHTML.replaceAll('__i__', i));
        // indeks baris baru unik antar-akun (pengisian bersama); urutan obat mengikuti urutan baris, bukan indeks
        document.getElementById('tambah-obat').addEventListener('click', () => {
            tambah(Date.now());
            daftar.lastElementChild.querySelector('input').focus();
        });
        // pengisian bersama: baris obat yang ditambah/dihapus akun lain (partials/kolaborasi)
        const form = daftar.closest('form');
        form?.addEventListener('kolaborasi:butuh', (e) => {
            const i = e.detail.match(/^obat\[(\w+)\]/)?.[1];
            if (i && !document.getElementById(`obat-${i}-nama`)) { tambah(i); }
        });
        form?.addEventListener('kolaborasi:hapus', (e) => {
            if (!e.detail.startsWith('obat[') || daftar.children.length < 2) { return; }
            [...form.elements].find((el) => el.name === e.detail)?.closest('[data-baris-obat]')?.remove();
        });
        // baris terakhir tidak dihapus, cukup dikosongkan
        daftar.addEventListener('click', (e) => {
            const tombol = e.target.closest('[data-hapus-obat]');
            if (!tombol) return;
            const baris = tombol.closest('[data-baris-obat]');
            if (daftar.children.length > 1) baris.remove();
            else baris.querySelectorAll('input').forEach((isian) => { if (isian.type === 'radio') { isian.checked = false; } else { isian.value = ''; } });
        });
        // "Lainnya" mewajibkan keterangan waktu minum dan langsung memfokuskannya
        daftar.addEventListener('change', (e) => {
            if (!e.target.matches('[data-waktu-obat]')) return;
            const lain = e.target.closest('[data-baris-obat]').querySelector('[data-waktu-lain]');
            lain.required = e.target.value === 'Lainnya';
            if (lain.required && e.isTrusted) lain.focus();
        });
    })();
</script>
