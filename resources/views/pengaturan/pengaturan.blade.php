{{-- pengaturan/pengaturan.blade.php — halaman Pengaturan (dibuka dari profil di sidebar), design system Pagi.
     Hanya ubah kata sandi (AuthController::ubahSandi); berhasil → dashboard dengan popup partials/popup-hasil. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['judul' => 'Pengaturan'])
    <style>
        .ps-kartu { display: grid; grid-template-columns: minmax(0, 17rem) minmax(0, 1fr); gap: 2rem; max-width: 60rem; }
        .ps-sisi { display: flex; flex-direction: column; gap: 1rem; padding: .5rem 0 0 .25rem; }
        .ps-gembok { display: grid; place-items: center; width: 3.5rem; height: 3.5rem; border-radius: 1.125rem; background: var(--strong); color: var(--on-primary); box-shadow: 0 .75rem 1.5rem -.75rem var(--strong); }
        .ps-gembok svg { width: 1.75rem; height: 1.75rem; }
        .ps-sisi .pl-cek { margin-top: .5rem; padding-top: 1.25rem; border-top: 1px solid color-mix(in srgb, var(--strong) 18%, transparent); }
        .ps-form { display: flex; flex-direction: column; gap: 1.5rem; padding: 2rem; border-radius: var(--radius-card); background: var(--surface-card); box-shadow: var(--shadow-sm); }
        .ps-form .pl-input { border-radius: var(--radius-button); padding-left: 1.25rem; }
        .ps-form .pl-btn[disabled] { opacity: .75; cursor: progress; }
        .ps-putar { width: 1.125rem; height: 1.125rem; border: 2px solid rgb(255 255 255 / .35); border-top-color: #fff; border-radius: 50%; animation: ps-putar .7s linear infinite; }
        @keyframes ps-putar { to { transform: rotate(360deg); } }
        @media (max-width: 760px) { .ps-kartu { grid-template-columns: 1fr; } .ps-form { padding: 1.5rem; } }
    </style>
</head>
<body class="overflow-x-hidden">

    @include('partials.sidebar')

    <main class="pl-main">

        <header class="pl-page-head">
            <div>
                <h1 class="pl-page-title">Pengaturan</h1>
                <p class="pl-page-sub">Jaga keamanan akun Anda dengan kata sandi yang kuat.</p>
            </div>
        </header>

        @if (session('status'))
            <div class="pl-alert pl-alert-notice pl-alert--ikon max-w-[60rem]" role="status">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                <p class="pl-alert__text">{{ session('status') }}</p>
            </div>
        @endif

        <section class="pl-panel ps-kartu" aria-labelledby="judul-sandi">
            <div class="ps-sisi">
                <span class="ps-gembok" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                </span>
                <h2 class="pl-panel__title" id="judul-sandi">Ubah Kata Sandi</h2>
                <p class="pl-panel__sub">Kata sandi baru langsung berlaku. Perangkat lain yang masuk dengan akun ini akan dikeluarkan.</p>
                {{-- Syarat dicentang langsung saat mengetik (auth.partials.skrip-sandi); sama dengan aturan server --}}
                <ul class="pl-cek" id="password-cek" data-cek-sandi="password" data-konfirmasi="password_confirmation" aria-label="Syarat kata sandi">
                    <li data-syarat="panjang">Minimal 8 karakter<span class="sr-only"></span></li>
                    <li data-syarat="huruf">Ada huruf<span class="sr-only"></span></li>
                    <li data-syarat="angka">Ada angka<span class="sr-only"></span></li>
                    <li data-syarat="cocok">Verifikasi cocok<span class="sr-only"></span></li>
                </ul>
            </div>

            <form method="POST" action="{{ route('pengaturan.sandi') }}" class="ps-form" id="form-sandi">
                @csrf
                @method('PUT')
                <div class="pl-field">
                    <label class="pl-field-label" for="current_password">Kata sandi saat ini</label>
                    @include('auth.partials.sandi', ['nama' => 'current_password', 'autocomplete' => 'current-password', 'fokus' => true])
                </div>
                <div class="pl-field">
                    <label class="pl-field-label" for="password">Kata sandi baru</label>
                    @include('auth.partials.sandi', ['nama' => 'password', 'autocomplete' => 'new-password', 'keterangan' => 'password-cek'])
                </div>
                <div class="pl-field">
                    <label class="pl-field-label" for="password_confirmation">Verifikasi kata sandi baru</label>
                    @include('auth.partials.sandi', ['nama' => 'password_confirmation', 'autocomplete' => 'new-password', 'keterangan' => 'password-cek'])
                </div>
                <div class="pl-form-actions">
                    <button type="submit" class="pl-btn pl-btn-primary" data-kirim>Simpan Kata Sandi</button>
                </div>
            </form>
        </section>
    </main>

    @include('auth.partials.skrip-sandi')
    <script>
        // Tombol jadi status memuat setelah formulir lolos validasi browser (cegah kirim ganda)
        document.getElementById('form-sandi').addEventListener('submit', (e) => {
            const tombol = e.target.querySelector('[data-kirim]');
            tombol.disabled = true;
            tombol.innerHTML = '<span class="ps-putar" aria-hidden="true"></span>Menyimpan…';
        });
    </script>
</body>
</html>
