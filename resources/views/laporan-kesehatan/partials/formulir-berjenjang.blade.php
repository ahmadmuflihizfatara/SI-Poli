{{-- laporan-kesehatan/partials/formulir-berjenjang.blade.php — gaya + skrip bersama formulir "Tambah keluhan" (perawat, KLB, psikolog). Diikutkan di <head>.
     Form: <form class="pl-form kb-form" id="form-keluhan"> berisi <section class="pl-panel" data-bagian="umum" data-tahap="1">
     dengan partial kepala-bagian di dalamnya. Tahap 2 dst. dirender [hidden]; tahap berikutnya terbuka setelah semua isian wajib di tahap sebelumnya benar.
     [data-petunjuk] = teks petunjuk tahap berikutnya; tombol submit dirender hidden + disabled sampai semua tahap terbuka. --}}
<style>
    html { scroll-behavior: smooth; }
    @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    /* bagian = panel berwarna seperti popup Catat Kontrol, muncul satu per satu */
    .kb-form { --tinggi-isian: clamp(40px, 2.75rem, 46px); --tinggi-label: calc(1.4 * max(14px, .875rem) + .5rem); }
    .kb-form > .pl-panel { gap: 1.25rem; padding: 1.5rem; border-radius: var(--radius-image); scroll-margin: 1.5rem; animation: kb-muncul .5s cubic-bezier(.2, 1.1, .4, 1) backwards; }
    @media (max-width: 640px) { .kb-form > .pl-panel { padding: 1rem; } }
    /* kepala bagian: nomor urut bulat + judul + penjelasan singkat + logo "Lengkap" (tempatnya sudah disediakan supaya isian tidak bergeser) */
    .kb-kepala { display: flex; align-items: flex-start; gap: 1rem; }
    .kb-no { display: grid; place-items: center; width: 2.25rem; height: 2.25rem; flex: none; border-radius: var(--radius-full); background: var(--primary-700); color: var(--on-primary); font: 600 max(14px, .875rem)/1 var(--font-sans); }
    .kb-form .pl-panel__title { font: 600 1.375rem/1.25 var(--font-sans); letter-spacing: -.01rem; }
    .kb-selesai { display: flex; align-items: center; gap: .625rem; flex: none; margin-left: auto; visibility: hidden; color: var(--strong); font: 600 max(14px, .875rem)/1.3 var(--font-sans); }
    .is-lengkap .kb-selesai { visibility: visible; }
    .kb-selesai__logo { position: relative; display: grid; place-items: center; width: 3rem; height: 3rem; border-radius: var(--radius-full); background: var(--primary-700); color: var(--on-primary); }
    .kb-selesai__logo svg { width: 1.625rem; height: 1.625rem; }
    .kb-serpih { position: absolute; left: 50%; top: 50%; width: .5rem; height: .5rem; border-radius: 2px; background: var(--w); opacity: 0; }
    @media (max-width: 640px) { .kb-selesai__teks { display: none; } }
    /* bagian baru lengkap: logo memantul & tergambar, cincin berdenyut, serpihan memancar, kilau menyapu panel */
    .kb-form > .pl-panel.is-rayakan { background-image: linear-gradient(105deg, transparent 35%, color-mix(in srgb, var(--primary-700) 38%, transparent) 50%, transparent 65%); background-size: 250% 100%; background-repeat: no-repeat;
        animation: kb-muncul .5s cubic-bezier(.2, 1.1, .4, 1) backwards, kb-kilau 1.1s ease-out both; }
    .is-rayakan .kb-selesai__logo { animation: kb-logo .7s cubic-bezier(.2, 1.6, .4, 1) backwards, kb-denyut 1s ease-out .45s 2; }
    .is-rayakan .kb-selesai__logo path { animation: kb-gambar .4s ease-out calc(.25s + var(--urut) * .25s) backwards; }
    .is-rayakan .kb-selesai__teks { animation: kb-teks .4s ease-out .35s backwards; }
    .is-rayakan .kb-serpih { animation: pl-serpih .9s cubic-bezier(.2, .7, .3, 1) .4s backwards; }
    @keyframes kb-muncul { from { opacity: 0; transform: translateY(1.5rem); } }
    @keyframes kb-kilau { from { background-position: 130% 0; } to { background-position: -60% 0; } }
    @keyframes kb-logo { from { opacity: 0; transform: scale(0) rotate(-120deg); } 55% { opacity: 1; transform: scale(1.35) rotate(8deg); } }
    @keyframes kb-denyut { from { box-shadow: 0 0 0 0 color-mix(in srgb, var(--primary-700) 55%, transparent); } to { box-shadow: 0 0 0 1.125rem transparent; } }
    @keyframes kb-gambar { from { stroke-dasharray: 13; stroke-dashoffset: 13; } to { stroke-dasharray: 13; stroke-dashoffset: 0; } }
    @keyframes kb-teks { from { opacity: 0; transform: translateX(-.5rem); } }
    @media (prefers-reduced-motion: reduce) { .kb-form > .pl-panel, .kb-form > .pl-panel.is-rayakan, .is-rayakan .kb-selesai :is(span, path, i) { animation: none; background-image: none; } }
    /* isian berbentuk pil seperti popup Catat Kontrol; huruf isian 16px supaya terbaca dan Safari iOS tidak memperbesar halaman */
    .kb-form .pl-field-label, .kb-form .pl-field > legend { font: 600 max(14px, .875rem)/1.4 var(--font-sans); }
    .kb-form .pl-input, .kb-form .pl-date__teks, .kb-form .pl-date__jam { font: 500 16px/1.4 var(--font-sans); }
    .kb-form .pl-input { min-height: var(--tinggi-isian); border-radius: var(--radius-button); }
    .kb-form input.pl-input { height: var(--tinggi-isian); padding: 0 1rem; }
    .kb-form .pl-input::placeholder { font-weight: 400; }
    .kb-form .pl-input:user-invalid { border-color: var(--danger); }
    .kb-form textarea.pl-input { min-height: 4rem; max-height: 16rem; padding: .625rem 1rem; border-radius: 1.25rem; field-sizing: content; resize: none; }
    .kb-form .pl-combo input.pl-input { padding: 0 2.5rem; }
    .kb-form .pl-combo__ikon { left: .875rem; }
    .kb-form .pl-combo__chev { right: .875rem; }
    .kb-form .pl-combo__chev, .kb-form .pl-combo__ikon { top: calc(var(--tinggi-isian) / 2); width: 1rem; height: 1rem; }
    .kb-form .pl-date--isian { min-height: var(--tinggi-isian); border-radius: var(--radius-button); }
    .kb-form .pl-option { min-height: 2.5rem; padding: 0 1rem; transition: background-color .15s, box-shadow .15s; }
    .kb-form .pl-option:hover:not(:has(input:checked)):not(:has(input:disabled)) { background: var(--cloud); box-shadow: inset 0 0 0 1px var(--strong); }
    .kb-form .pl-option:not(.kb-parah):has(input:checked):hover { background: var(--strong-hover); }
    .kb-form .pl-btn-ghost:hover { background: var(--cloud); box-shadow: inset 0 0 0 1px var(--strong); opacity: 1; }
    .kb-form [data-petunjuk] { margin: 0 auto 0 0; }
    /* pilihan selebar isinya, tanggal berikutnya mengisi sisa baris */
    .kb-lanjut { grid-template-columns: auto minmax(0, 1fr); }
    @media (max-width: 640px) { .kb-lanjut { grid-template-columns: minmax(0, 1fr); } }
</style>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('form-keluhan'), kirim = form.querySelector('[type="submit"]'), petunjuk = form.querySelector('[data-petunjuk]');
        const semua = [...form.querySelectorAll('[data-bagian]')], terbuka = () => semua.filter((b) => !b.hidden), dirayakan = new Set();

        // validity, bukan checkValidity, agar tidak memicu popup galat. Nilai ikut diperiksa: isian yang dikunci akun lain (readonly) selalu dianggap valid oleh browser
        const benar = (bagian) => [...bagian.querySelectorAll('input, textarea')].every((el) => el.validity.valid && (!el.required || el.type === 'radio' || el.value.trim() !== ''));
        // bagian tanpa isian wajib (Kondisi Kesehatan) lengkap bila isian utamanya, di luar toggle Lanjutan, terisi semua
        const lengkap = (bagian) => benar(bagian) && (bagian.querySelector('[required]') !== null || [...bagian.querySelectorAll('input:not(details *)')].every((el) => el.value !== ''));

        const tandai = (bagian, rayakan) => {
            const ya = lengkap(bagian);
            bagian.classList.toggle('is-lengkap', ya);
            if (!ya || dirayakan.has(bagian)) { return; }
            dirayakan.add(bagian); // animasinya sekali saja, tidak berulang tiap kali baris obat ditambah
            if (!rayakan) { return; }
            bagian.classList.add('is-rayakan');
            setTimeout(() => bagian.classList.remove('is-rayakan'), 2600);
        };

        const periksa = (rayakan = true, gulir = false) => {
            terbuka().forEach((bagian) => tandai(bagian, rayakan));
            const tahap = semua.find((bagian) => bagian.hidden)?.dataset.tahap;
            if (!tahap || !terbuka().every(benar)) { return; }
            const baru = semua.filter((bagian) => bagian.dataset.tahap === tahap);
            baru.forEach((bagian) => { bagian.hidden = false; tandai(bagian, false); });
            tulisPetunjuk();
            if (gulir) { baru[0].scrollIntoView({ block: 'nearest' }); }
            periksa(false); // isian tahap berikutnya bisa sudah terisi (pengisian bersama, tombol kembali browser)
        };

        const tulisPetunjuk = () => {
            const tahap = semua.find((bagian) => bagian.hidden)?.dataset.tahap;
            const nama = semua.filter((bagian) => bagian.dataset.tahap === tahap).map((bagian) => bagian.querySelector('h2').textContent);
            petunjuk.textContent = tahap ? `Isi kolom bertanda * di atas untuk membuka ${nama.join(' dan ')}.` : '';
            kirim.hidden = kirim.disabled = !!tahap;
        };

        // change/focusout, bukan input: bagian baru dianggap selesai setelah petugas selesai mengetik. Jeda kecil supaya tombol yang sedang diklik tidak bergeser
        form.addEventListener('change', () => periksa());
        form.addEventListener('focusout', () => setTimeout(periksa, 150));
        // change dari combobox tidak menggelembung ke form; setelah memilih dari daftar, tahap yang baru terbuka digulir ke layar
        form.querySelectorAll('[data-combo]').forEach((combo) => combo.querySelector('input[type="hidden"]').addEventListener('change', () => periksa(true, combo.contains(document.activeElement))));
        addEventListener('pageshow', () => { tulisPetunjuk(); periksa(false); });
    });
</script>
