{{-- partials/tutorial.blade.php — tutorial terpandu: mentor (burung hantu) berdiri di dekat fitur, menunjuknya, dan menjelaskan kegunaannya (gaya .tt-* di pulih.css).
     Diikutkan partials.sidebar, dibuka tombol #tombol-tutorial. Naskahnya di config/tutorial.php: halaman hanya memuat daftar bab sesuai hak akses,
     isi langkahnya diambil dari route('tutorial') saat tutorial dibuka.
     Akun baru: setelah mengganti kata sandi dari admin, dashboard membukanya sendiri (flash session 'tutorial' dari AuthController::ubahSandi).
     <dialog> modal = halaman di belakangnya tidak bisa diklik, jadi data tidak berubah selama tutorial. Tur yang pindah halaman dilanjutkan lewat sessionStorage. --}}
@php
    $babTutorial = \App\Http\Controllers\TutorialController::bab()
        ->filter(fn (array $bab) => empty($bab['rincian']) || request()->routeIs($bab['route']))
        ->map(fn (array $bab, string $kunci) => [
            'kunci' => $kunci,
            'judul' => $bab['judul'],
            'url' => ! empty($bab['rincian']) || $bab['route'] === ['*'] ? null : route($bab['route'][0]),
            'diSini' => request()->routeIs($bab['route']),
        ])->values();
    // Ikon daftar isi = ikon menu di sidebar ($menu, $menuAdmin dari partials.sidebar); bab tanpa menu memakai 'ikon' di naskah, bab rincian ikon dokumen
    $ikonMenu = array_column([...$menu, ...($menuAdmin ?? [])], 'icon', 'route');
    $ikonBab = fn (string $kunci) => config("tutorial.$kunci.ikon") ?? $ikonMenu[config("tutorial.$kunci.route")[0]]
        ?? 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m5.231 13.481L15 17.25m-4.5-15H5.625c-.621 0-1.125.504-1.125 1.125v16.5c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Zm2.25 10.875a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z';
    $pilihan = [
        'sini' => ['Jelaskan halaman ini', 'M15.042 21.672 13.684 16.6m0 0-2.51 2.225.569-9.47 5.227 7.917-3.286-.672ZM12 2.25V4.5m5.834.166-1.591 1.591M20.25 10.5H18M7.757 14.743l-1.59 1.59M6 10.5H3.75m4.007-4.243-1.59-1.59'],
        'tur' => ['Tutorial awal', 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM15.91 11.672a.375.375 0 0 1 0 .656l-5.603 3.113a.375.375 0 0 1-.557-.328V8.887c0-.286.307-.466.557-.327l5.603 3.112Z'],
    ];
@endphp

<dialog id="tutorial" class="tt" aria-labelledby="tt-judul" aria-describedby="tt-teks" @if (session('tutorial')) data-sambut="{{ auth()->user()->name }}" @endif>
    <div class="tt-sorot" aria-hidden="true"></div>
    <svg class="tt-panah" aria-hidden="true">
        <defs><marker id="tt-ujung" viewBox="0 0 10 10" refX="7" refY="5" markerWidth="4" markerHeight="4" orient="auto"><path d="M1 1l7 4-7 4Z"/></marker></defs>
        <path data-panah marker-end="url(#tt-ujung)"/>
    </svg>

    <div class="tt-mentor">
        <div class="tt-tokoh" aria-hidden="true">
            {{-- semua pose ditumpuk, hanya satu yang tampak; lazy: baru diunduh saat tutorial dibuka --}}
            <div class="tt-wajah">
                @foreach (\App\Http\Controllers\TutorialController::POSE as $pose)
                    <img src="{{ asset("images/mentor/$pose.webp") }}" alt="" width="322" height="322" loading="lazy" data-pose="{{ $pose }}">
                @endforeach
            </div>
        </div>

        <div class="tt-balon" tabindex="-1">
            <div class="tt-kepala-balon">
                <p><b>Burung Hantu</b><span>Mentor SI-Poli</span></p>
                <button type="button" class="pl-icon-btn" data-tt="tutup" aria-label="Tutup tutorial">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div aria-live="polite">
                <h2 class="tt-judul" id="tt-judul"></h2>
                <p class="tt-teks" id="tt-teks"></p>
            </div>

            {{-- pilihan awal; daftar isi tersimpan di balik toggle --}}
            <div class="tt-menu">
                <div class="tt-pilihan">
                    @foreach ($pilihan as $perintah => [$label, $ikon])
                        <button type="button" class="pl-btn pl-btn-primary" data-tt="{{ $perintah }}">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon }}"/></svg>{{ $label }}
                        </button>
                    @endforeach
                </div>
                <details class="pl-lanjutan">
                    <summary><span>Lanjutan<small>Daftar isi, {{ $babTutorial->count() }} bagian</small></span></summary>
                    {{-- nomor dibaca ke bawah dulu, baru ke kolom kanan --}}
                    <ol class="tt-isi" style="--baris: {{ ceil($babTutorial->count() / 2) }}">
                        @foreach ($babTutorial as $bab)
                            <li><button type="button" data-bab="{{ $bab['kunci'] }}">
                                <b>{{ $loop->iteration }}</b>
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikonBab($bab['kunci']) }}"/></svg>
                                <span>{{ $bab['judul'] }}</span>
                            </button></li>
                        @endforeach
                    </ol>
                </details>
            </div>

            {{-- penjelasan per langkah --}}
            <div class="tt-langkah">
                <p class="tt-maju"><span data-nama-bab></span><span data-hitung-langkah></span></p>
                <div class="tt-bilah" aria-hidden="true"><i></i></div>
                <div class="tt-aksi">
                    <button type="button" class="pl-btn pl-btn-ghost pl-btn-sm" data-tt="kembali">Kembali</button>
                    <button type="button" class="pl-btn pl-btn-primary pl-btn-sm" data-tt="lanjut">Lanjut</button>
                </div>
            </div>
        </div>
    </div>
</dialog>

<script>
    (() => {
        const semuaBab = {{ \Illuminate\Support\Js::from($babTutorial) }}, KUNCI = 'tutorial';
        const dialog = document.getElementById('tutorial'), cari = (s) => dialog.querySelector(s);
        const sidebar = document.getElementById('sidebar'), gagang = document.getElementById('sidebar-gagang');
        const mentor = cari('.tt-mentor'), tokoh = cari('.tt-tokoh'), semuaPose = dialog.querySelectorAll('[data-pose]');
        const sorot = cari('.tt-sorot'), panah = cari('[data-panah]'), tombolLanjut = cari('[data-tt="lanjut"]'), tombolKembali = cari('[data-tt="kembali"]');
        const tenang = matchMedia('(prefers-reduced-motion: reduce)');
        const babSini = semuaBab.findLast((b) => b.diSini); // bab "menu" berlaku di semua halaman, jadi bab halaman ini = yang terakhir cocok

        // Naskah diambil sekali per halaman; bila gagal (koneksi putus), percobaan berikutnya mengambil ulang
        let naskah = null;
        const muatNaskah = () => naskah ??= fetch(@json(route('tutorial')), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then((r) => r.ok ? r.json() : Promise.reject(r.status))
            .catch((galat) => { naskah = null; throw galat; });

        let bab = null, langkah = [], ke = 0, tur = false, sasaran = null, aksiLanjut = null, aksiKembali = null, kembalikan = [];

        // ---------- Mencari fitur yang ditunjuk ----------
        const tampak = (el) => el.getClientRects().length > 0;
        const temukan = ([selektor, , , intip]) => [...document.querySelectorAll(selektor)].find((el) => intip || tampak(el));
        const tersedia = (semuaLangkah) => semuaLangkah.filter((l) => !l[0] || temukan(l));
        // Bagian formulir yang belum terbuka diperlihatkan sementara, lalu ditutup lagi saat langkahnya selesai
        const intipBagian = (el) => {
            for (let induk = el; induk; induk = induk.parentElement) {
                if (induk.hidden) { induk.hidden = false; kembalikan.push(() => { induk.hidden = true; }); }
            }
        };
        const tutupIntip = () => { kembalikan.forEach((f) => f()); kembalikan = []; };
        const aturSidebar = (terbuka) => sidebar.dispatchEvent(new CustomEvent('atur', { detail: terbuka }));

        // ---------- Berbicara ----------
        const ucap = (judul, teks, pose) => {
            const kata = teks.split(' ');
            semuaPose.forEach((gambar) => gambar.classList.toggle('is-aktif', gambar.dataset.pose === pose));
            cari('#tt-judul').textContent = judul;
            cari('#tt-teks').replaceChildren(...kata.map((k, i) => {
                const span = document.createElement('span');
                span.textContent = `${k} `;
                span.style.setProperty('--i', i);
                return span;
            }));
            if (!tenang.matches) { tokoh.animate([{ transform: 'none' }, { transform: 'translateY(-4px) scale(1.02)' }], { duration: 180, easing: 'ease-out', direction: 'alternate', iterations: Math.ceil(kata.length * 45 / 360) * 2 }); }
        };

        const tampilkan = () => {
            tutupIntip();
            const l = langkah[ke], awal = ke === 0, akhir = ke === langkah.length - 1, posisi = semuaBab.indexOf(bab);
            dialog.dataset.tampilan = 'langkah';
            sasaran = l[0] ? temukan(l) : null;
            if (sasaran && l[3]) { intipBagian(sasaran); }
            aturSidebar(!!sasaran && sidebar.contains(sasaran));
            sasaran?.scrollIntoView({ block: sasaran.offsetHeight > innerHeight * .5 ? 'start' : 'center', inline: 'nearest', behavior: 'instant' });
            ucap(l[1], l[2], l[4]);
            cari('[data-nama-bab]').textContent = bab.judul;
            cari('[data-hitung-langkah]').textContent = `${ke + 1} dari ${langkah.length}`;
            cari('.tt-bilah i').style.width = `${(ke + 1) / langkah.length * 100}%`;
            tombolKembali.disabled = awal && !(tur && posisi > 0);
            tombolLanjut.textContent = !akhir ? 'Lanjut' : tur && semuaBab[posisi + 1] ? 'Bab berikutnya' : 'Selesai';
            aksiLanjut = () => geser(1);
            aksiKembali = () => geser(-1);
            if (tombolKembali.disabled || !dialog.contains(document.activeElement)) { tombolLanjut.focus({ preventScroll: true }); }
        };

        // ---------- Berpindah langkah, bab, dan halaman ----------
        const geser = (arah) => {
            if (langkah[ke + arah]) { ke += arah; tampilkan(); return; }
            const berikut = tur && semuaBab[semuaBab.indexOf(bab) + arah];
            if (berikut) { mulai(berikut, true, arah < 0); } else if (arah > 0) { dialog.close(); }
        };
        const mulai = (b, sebagaiTur, dariAkhir = false) => {
            if (!b.diSini) { pindah(b, sebagaiTur, dariAkhir); return; }
            muatNaskah().then((isi) => {
                if (!dialog.open) { return; }
                bab = b; tur = sebagaiTur; langkah = tersedia(isi[b.kunci]);
                ke = dariAkhir ? langkah.length - 1 : 0;
                if (langkah.length) { tampilkan(); } else { geser(dariAkhir ? -1 : 1); }
            }, () => beriTahu('Penjelasan belum bisa dimuat', 'Periksa koneksi Anda, lalu coba lagi.', 'masalah', 'Coba lagi', () => mulai(b, sebagaiTur, dariAkhir)));
        };

        // Pesan mentor di luar langkah: satu tindakan lewat tombol utama, atau kembali ke langkah/pilihan sebelumnya
        const beriTahu = (judul, teks, pose, labelTombol, aksi) => {
            tutupIntip();
            sasaran = null;
            dialog.dataset.tampilan = 'pesan';
            ucap(judul, teks, pose);
            tombolLanjut.textContent = labelTombol;
            aksiLanjut = aksi;
            aksiKembali = bab ? tampilkan : bukaMenu;
            tombolKembali.disabled = false;
            tombolLanjut.focus();
        };

        // Isian yang belum disimpan hilang bila halaman ditinggalkan, jadi pengguna diberi tahu dulu
        let adaIsian = false;
        document.addEventListener('input', (e) => { adaIsian ||= e.isTrusted && !!e.target.closest('main form[method="POST" i]'); }, true);
        const pindah = (b, sebagaiTur, dariAkhir) => {
            const buka = () => {
                try { sessionStorage.setItem(KUNCI, JSON.stringify({ kunci: b.kunci, tur: sebagaiTur, dariAkhir })); } catch (e) {}
                location.href = b.url;
            };
            if (!adaIsian) { buka(); return; }
            beriTahu('Isian Anda belum disimpan', `Bab "${b.judul}" ada di halaman lain. Kalau pindah sekarang, isian di halaman ini bisa hilang. Simpan dulu bila masih diperlukan.`, 'perhatian', 'Tetap pindah', buka);
        };

        const bukaMenu = (judul = 'Mau saya jelaskan yang mana?', teks = 'Pilih salah satu. Kalau hanya butuh bagian tertentu, buka Lanjutan untuk melihat daftar isinya.', pose = 'bantuan') => {
            tutupIntip();
            bab = sasaran = null;
            dialog.dataset.tampilan = 'menu';
            cari('.pl-lanjutan').open = false;
            cari('[data-tt="sini"]').hidden = !babSini || babSini.url === null && babSini === semuaBab[0];
            ucap(judul, teks, pose);
            cari('.tt-balon').focus(); // bukan ke salah satu tombol: bingkai fokus membuat dua pilihan tampak berbeda
        };

        // ---------- Menempatkan mentor, sorotan, dan panah (tiap bingkai, jadi ikut gulir, ubah ukuran, dan animasi halaman) ----------
        const TEPI = 12, JARAK = 68, MIRING = 30; // tepi layar, jarak mentor ke fitur, kemiringan terbesar saat menunjuk (derajat)
        const kini = {};
        let pertama = true, waktuLalu = 0;
        const batasi = (nilai, min, maks) => Math.max(min, Math.min(nilai, maks));
        const gambar = (waktu) => {
            if (!dialog.open) { return; }
            const L = dialog.clientWidth, T = dialog.clientHeight, lebar = mentor.offsetWidth, tinggi = mentor.offsetHeight, t = tokoh.offsetWidth;
            const r = sasaran?.getBoundingClientRect(), ada = !!r && r.width > 0;
            const x1 = ada ? batasi(r.left - 8, 4, L - 8) : L / 2, x2 = ada ? batasi(r.right + 8, x1, L - 4) : x1;
            const y1 = ada ? batasi(r.top - 8, 4, T - 8) : T / 2, y2 = ada ? batasi(r.bottom + 8, y1, T - 4) : y1;
            const cx = (x1 + x2) / 2, cy = (y1 + y2) / 2, muatX = lebar + JARAK + TEPI, muatY = tinggi + JARAK + TEPI;

            let arah = 'tengah', mx = (L - lebar) / 2, my = (T - tinggi) / 2;
            if (ada) {
                // tokoh tepat di bawah/atas fitur, balonnya ke samping
                mx = cx - t / 2 + lebar <= L - TEPI ? cx - t / 2 : cx + t / 2 - lebar;
                if (L - x2 >= muatX) { arah = 'kanan'; mx = x2 + JARAK; my = cy - tinggi / 2; }
                else if (x1 >= muatX) { arah = 'kiri'; mx = x1 - JARAK - lebar; my = cy - tinggi / 2; }
                else if (T - y2 >= muatY) { arah = 'bawah'; my = y2 + JARAK; }
                else if (y1 >= muatY) { arah = 'atas'; my = y1 - JARAK - tinggi; }
                else { arah = 'pojok'; mx = L - lebar; my = T - tinggi; } // fitur terlalu besar: mentor berdiri di pojok
                mx = batasi(mx, TEPI, L - lebar - TEPI);
                my = batasi(my, TEPI, T - tinggi - TEPI);
            }
            const sisi = ada && cx < mx + lebar / 2 ? 'kiri' : 'kanan'; // tokoh berdiri di sisi yang dekat dengan fitur dan menghadap ke sana
            mentor.dataset.arah = arah;
            mentor.dataset.sisi = ada ? sisi : 'sapa';

            // pusat tokoh di layar → titik terdekat di tepi fitur
            const bx = (kini.mx ?? mx) + tokoh.offsetLeft + t / 2, by = (kini.my ?? my) + tokoh.offsetTop + t / 2;
            const didalam = bx > x1 && bx < x2 && by > y1 && by < y2;
            const tx = didalam ? cx : batasi(bx, x1, x2), ty = didalam ? cy : batasi(by, y1, y2);
            // badan condong ke arah fitur; arah tepatnya ditunjukkan panah
            const miring = ada ? batasi(Math.atan2(ty - by, (tx - bx) * (sisi === 'kiri' ? -1 : 1)) * 180 / Math.PI, -MIRING, MIRING) : 0;

            const tuju = { x: x1, y: y1, w: x2 - x1, h: y2 - y1, mx, my, miring }, laju = pertama || tenang.matches ? 1 : 1 - Math.exp((waktuLalu - waktu) / 110); // berbasis waktu: sama cepat di FPS berapa pun
            for (const n in tuju) { kini[n] = pertama ? tuju[n] : kini[n] + (tuju[n] - kini[n]) * laju; }
            pertama = false;
            waktuLalu = waktu;

            sorot.style.transform = `translate(${kini.x}px, ${kini.y}px)`;
            sorot.style.width = `${kini.w}px`;
            sorot.style.height = `${kini.h}px`;
            mentor.style.transform = `translate(${kini.mx}px, ${kini.my}px)`;
            mentor.style.setProperty('--miring', `${kini.miring}deg`);

            // panah dari tepi tokoh ke tepi fitur; disembunyikan bila terlalu dekat atau mentor berdiri di atas fiturnya
            const jarak = Math.hypot(tx - bx, ty - by), awal = t / 2 + 12, ux = (tx - bx) / jarak, uy = (ty - by) / jarak, akhir = jarak - 8;
            const tampil = ada && !didalam && akhir - awal > 14;
            panah.style.opacity = tampil ? 1 : 0;
            if (tampil) {
                const lengkung = (akhir - awal) * .18, tengah = (awal + akhir) / 2;
                panah.setAttribute('d', `M${bx + ux * awal} ${by + uy * awal}Q${bx + ux * tengah - uy * lengkung} ${by + uy * tengah + ux * lengkung} ${bx + ux * akhir} ${by + uy * akhir}`);
            }
            requestAnimationFrame(gambar);
        };

        const buka = () => {
            dialog.showModal();
            pertama = true;
            requestAnimationFrame(gambar);
        };

        // ---------- Tombol & papan ketik ----------
        const perintah = {
            tutup: () => dialog.close(), kembali: () => aksiKembali(), lanjut: () => aksiLanjut(),
            tur: () => mulai(semuaBab[0], true), sini: () => mulai(babSini, false),
        };
        // Peristiwa di dalam tutorial tidak diteruskan ke halaman: sidebar tidak menutup sendiri dan pintasan halaman tidak ikut berjalan
        ['click', 'mousemove', 'keydown'].forEach((jenis) => dialog.addEventListener(jenis, (e) => e.stopPropagation()));
        dialog.addEventListener('click', (e) => {
            const tombol = e.target.closest('button');
            if (tombol?.dataset.tt) { perintah[tombol.dataset.tt](); }
            if (tombol?.dataset.bab) { mulai(semuaBab.find((b) => b.kunci === tombol.dataset.bab), false); }
        });
        dialog.addEventListener('keydown', (e) => {
            if (dialog.dataset.tampilan !== 'langkah') { return; }
            if (e.key === 'ArrowRight') { aksiLanjut(); }
            if (e.key === 'ArrowLeft' && !tombolKembali.disabled) { geser(-1); }
        });
        dialog.addEventListener('close', () => {
            tutupIntip();
            sasaran = null;
            aturSidebar(false);
            gagang.focus({ preventScroll: true }); // fokus bawaan kembali ke tombol di sidebar dan akan menahan sidebar tetap terbuka
        });
        document.getElementById('tombol-tutorial').addEventListener('click', () => { aturSidebar(false); buka(); bukaMenu(); muatNaskah().catch(() => {}); });

        // Lanjutkan tur yang baru berpindah ke halaman ini, setelah isi halaman (kerangka dashboard, grafik) selesai dimuat
        addEventListener('load', () => setTimeout(() => {
            let lanjutan = null;
            try { lanjutan = JSON.parse(sessionStorage.getItem(KUNCI)); sessionStorage.removeItem(KUNCI); } catch (e) {}
            const tujuan = lanjutan && semuaBab.find((b) => b.kunci === lanjutan.kunci && b.diSini);
            if (tujuan) { muatNaskah().catch(() => {}).then(() => { buka(); mulai(tujuan, lanjutan.tur, lanjutan.dariAkhir); }); }
            else if (dialog.dataset.sambut) {
                buka();
                bukaMenu(`Selamat datang, ${dialog.dataset.sambut}!`, 'Kata sandi baru Anda sudah tersimpan. Sebelum mulai bekerja, mau saya kenalkan dulu dengan SI-Poli? Pilih Tutorial awal untuk berkeliling bersama saya.', 'siap-mulai');
                muatNaskah().catch(() => {});
            }
        }));
        addEventListener('pageshow', (e) => { if (e.persisted && dialog.open) { dialog.close(); } }); // tombol kembali browser
    })();
</script>
