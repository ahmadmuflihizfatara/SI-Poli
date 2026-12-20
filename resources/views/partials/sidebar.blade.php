{{-- partials/sidebar.blade.php — SideNav design system Pagi.
     Pakai: @include('partials.sidebar') lalu beri konten utama class "pl-main" (harus sibling setelah sidebar).
     Tambah/ubah menu cukup di array $menu di bawah. Ikon = atribut "d" path SVG (heroicons outline).
     'gate' (opsional) = nama Gate yang wajib dimiliki pengguna agar menu tampil.
     'aktif' (opsional) = pola nama route yang ikut menandai menu aktif, mis. halaman tambah/ubah. --}}
@php
    $menu = [
        ['label' => 'Dashboard',         'route' => 'dashboard',               'icon' => 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
        ['label' => 'Laporan Kesehatan', 'route' => 'laporan-kesehatan.index', 'aktif' => 'laporan-kesehatan.*', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['label' => 'Riwayat Kesehatan', 'route' => 'riwayat-kesehatan.index', 'gate' => 'riwayat-kesehatan', 'aktif' => 'riwayat-kesehatan.*', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-2.636-6.364L21 8m0 0V3m0 5h-5'],
        ['label' => 'Pemeriksaan Kesehatan', 'route' => 'pemeriksaan-kesehatan.index', 'gate' => 'bagian-pemeriksaan', 'aktif' => 'pemeriksaan-kesehatan.*', 'icon' => 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z'],
        ['label' => 'Kejadian Luar Biasa',   'route' => 'klb.index', 'gate' => 'bagian-klb', 'aktif' => 'klb.*', 'icon' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z'],
    ];
    $pengguna = auth()->user();
    $inisialPengguna = collect(preg_split('/\s+/', trim($pengguna->name)))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('');
@endphp

<aside id="sidebar" aria-label="Navigasi utama" class="pl-side">

    <div class="pl-side__top">
        <a href="{{ route('dashboard') }}" class="pl-side__brand">
            <img src="{{ asset('images/logo-poltek.png') }}" alt="Logo Politeknik Siber dan Sandi Negara">
            <span><b>SI-Poliklinik</b><span>Poliklinik Poltek SSN</span></span>
        </a>
    </div>

    <nav class="pl-side__group">
        @foreach ($menu as $item)
            {{-- 'gate' (opsional) = menu hanya untuk bagian tertentu, mis. psikolog tidak melihat Pemeriksaan & KLB --}}
            @continue(isset($item['gate']) && $pengguna->cannot($item['gate']))
            @php $aktif = request()->routeIs($item['aktif'] ?? $item['route']); @endphp
            <a href="{{ route($item['route']) }}" data-tip="{{ $item['label'] }}" @class(['pl-side__link', 'is-active' => $aktif]) @if ($aktif) aria-current="page" @endif>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                <span class="pl-side__text">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    @can('admin')
        @php
            $menuAdmin = [
                ['label' => 'Data Taruna', 'route' => 'taruna.index', 'aktif' => 'taruna.*', 'icon' => 'M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5'],
                ['label' => 'Data Pegawai', 'route' => 'pegawai.index', 'aktif' => 'pegawai.*', 'icon' => 'M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z'],
                ['label' => 'Manajemen Akun', 'route' => 'akun.index', 'aktif' => 'akun.*', 'icon' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z'],
                ['label' => 'Log Sistem', 'route' => 'log.index', 'aktif' => 'log.*', 'icon' => 'M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z'],            ];
        @endphp
        <nav class="pl-side__group" aria-label="Menu admin">
            <p class="pl-side__label">Admin</p>
            @foreach ($menuAdmin as $item)
                @php $aktif = request()->routeIs($item['aktif']); @endphp
                <a href="{{ route($item['route']) }}" data-tip="{{ $item['label'] }}"
                    @class(['pl-side__link', 'is-active' => $aktif]) @if ($aktif) aria-current="page" @endif>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                    <span class="pl-side__text">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    @endcan

    <div class="pl-side__foot">
        {{-- Tutorial: mentor menunjuk dan menjelaskan fitur satu per satu (partials.tutorial) --}}
        <button id="tombol-tutorial" type="button" data-tip="Tutorial" class="pl-side__link" aria-haspopup="dialog" aria-controls="tutorial">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.26 4.5h15.48M5.25 4.5v10.5a1.5 1.5 0 0 0 1.5 1.5h10.5a1.5 1.5 0 0 0 1.5-1.5V4.5M12 16.5v2.25M8.25 21 12 18.75 15.75 21M10.5 7.75v5l4-2.5-4-2.5Z"/></svg>
            <span class="pl-side__text">Tutorial</span>
        </button>
        {{-- Profil membuka halaman Pengaturan (ubah kata sandi) --}}
        <a href="{{ route('pengaturan') }}" class="pl-side__user" data-tip="Buka pengaturan" @if (request()->routeIs('pengaturan')) aria-current="page" @endif>
            <span class="pl-avatar pl-avatar--sm" aria-hidden="true">{{ $inisialPengguna }}</span>
            <span class="pl-side__text min-w-0"><b>{{ $pengguna->name }}</b><span>{{ \App\Http\Controllers\AkunController::ROLE[$pengguna->role] ?? $pengguna->role }}</span></span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" data-tip="Keluar" class="pl-side__link">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                <span class="pl-side__text">Keluar</span>
            </button>
        </form>
    </div>
</aside>

{{-- Penanda sidebar tersembunyi: gagang di tepi kiri (bisa diklik/disentuh/Enter) + petunjuk sekali untuk pengguna baru --}}
<button id="sidebar-gagang" type="button" class="pl-side-gagang" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu navigasi">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
</button>
<div id="sidebar-petunjuk" class="pl-side-petunjuk" role="status" hidden>
    <p><b>Menu ada di sini</b>Arahkan kursor ke tepi kiri layar atau klik tombol ini untuk membuka menu.</p>
    <button type="button" class="pl-btn pl-btn-primary pl-btn-sm" data-tutup-petunjuk>Mengerti</button>
</div>
<div id="sidebar-tip" class="pl-side-tip" role="tooltip"></div>

<script>
    (() => {
        const sidebar = document.getElementById('sidebar');
        const gagang = document.getElementById('sidebar-gagang'), petunjuk = document.getElementById('sidebar-petunjuk');
        // Sidebar tersembunyi; muncul (menimpa halaman) saat kursor menyentuh tepi kiri layar atau gagang diklik,
        // dan baru hilang JEDA ms setelah kursor meninggalkannya
        const TEPI = 16, JEDA = 1200;
        let timer = null;

        // Petunjuk tampil sampai pengguna menutupnya atau pertama kali membuka sidebar (diingat per browser)
        const KUNCI = 'petunjuk-sidebar-dilihat';
        const sudahLihat = () => { try { return localStorage.getItem(KUNCI) === '1'; } catch (e) { return true; } };
        const tandaiDilihat = () => {
            petunjuk.hidden = true;
            gagang.classList.remove('is-baru');
            try { localStorage.setItem(KUNCI, '1'); } catch (e) {}
        };
        if (!sudahLihat()) {
            petunjuk.hidden = false;
            gagang.classList.add('is-baru');
        }
        petunjuk.querySelector('[data-tutup-petunjuk]').addEventListener('click', tandaiDilihat);

        const atur = (terbuka) => {
            clearTimeout(timer);
            timer = null;
            sidebar.classList.toggle('is-open', terbuka);
            gagang.setAttribute('aria-expanded', String(terbuka));
            gagang.setAttribute('aria-label', terbuka ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            if (terbuka) { tandaiDilihat(); }
        };
        const tutupNanti = () => {
            clearTimeout(timer);
            timer = setTimeout(() => atur(false), JEDA);
        };
        document.addEventListener('mousemove', (e) => {
            if (e.clientX <= TEPI || sidebar.contains(e.target) || gagang.contains(e.target)) {
                if (!sidebar.classList.contains('is-open') || timer) { atur(true); }
            } else if (sidebar.classList.contains('is-open') && !timer) {
                tutupNanti();
            }
        });
        sidebar.addEventListener('atur', (e) => atur(e.detail)); // dibuka/ditutup tutorial
        // Klik selalu membuka (hover sudah membuka lebih dulu, jadi toggle akan langsung menutupnya lagi)
        gagang.addEventListener('click', () => atur(true));
        // Layar sentuh tidak punya hover: ketuk di luar sidebar untuk menutup; Esc juga menutup
        document.addEventListener('click', (e) => {
            if (sidebar.classList.contains('is-open') && !sidebar.contains(e.target) && !gagang.contains(e.target)) { atur(false); }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && sidebar.classList.contains('is-open')) { atur(false); gagang.focus(); }
        });

        // Tooltip kustom (pengganti title bawaan browser) untuk elemen ber-[data-tip] di sidebar.
        // Hanya muncul bila menambah informasi: teks berbeda dari label yang terlihat, atau label terpotong (…).
        const tip = document.getElementById('sidebar-tip');
        let tunda = null, aktif = null;
        const perluTip = (el) => {
            const teks = el.querySelector('.pl-side__text');
            const terpotong = teks && [teks, ...teks.children].some((t) => t.scrollWidth > t.clientWidth);
            return terpotong || !teks || el.dataset.tip !== teks.textContent.trim();
        };
        const tampil = (el) => {
            if (el === aktif) { return; }
            sembunyi();
            aktif = el;
            if (!perluTip(el)) { return; }
            tunda = setTimeout(() => {
                tip.textContent = el.dataset.tip;
                const r = el.getBoundingClientRect();
                tip.style.left = `${r.right + 10}px`;
                tip.style.top = `${r.top + r.height / 2}px`;
                tip.classList.add('on');
            }, 350);
        };
        function sembunyi() { clearTimeout(tunda); aktif = null; tip.classList.remove('on'); }
        sidebar.addEventListener('mouseover', (e) => { const el = e.target.closest('[data-tip]'); el ? tampil(el) : sembunyi(); });
        sidebar.addEventListener('mouseleave', sembunyi);
        sidebar.addEventListener('focusin', (e) => { const el = e.target.closest('[data-tip]'); if (el) { tampil(el); } });
        sidebar.addEventListener('focusout', sembunyi);
        sidebar.addEventListener('scroll', sembunyi);
    })();
</script>

@include('partials.tutorial')

{{-- Popup hasil aksi (simpan, hapus, aktif/nonaktif) dari flash session 'popup'; sidebar ada di semua halaman setelah masuk --}}
@includeWhen(session('popup'), 'partials.popup-hasil', session('popup') ?? [])
