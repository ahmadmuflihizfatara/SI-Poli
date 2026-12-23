{{-- manajemen-akun/tambah-akun.blade.php — formulir "Tambah akun" design system Pagi (warna palet aplikasi). Khusus admin (route can:admin). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['judul' => 'Tambahkan Akun Baru'])
</head>
<body class="overflow-x-hidden">

    @include('partials.sidebar')

    @php $wajib = '<span class="pl-req" aria-hidden="true">*</span>'; @endphp

    <main class="pl-main">

        <header class="pl-page-head">
            <div>
                <a href="{{ route('akun.index') }}" class="pl-back">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    Kembali
                </a>
                <h1 class="pl-page-title">Tambahkan Akun Baru</h1>
                <p class="pl-page-sub">Tambahkan akun pengguna baru. Kolom bertanda * wajib diisi.</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="pl-alert pl-alert-accent" role="alert">{{ $errors->first() }}</div>
        @endif

        <form id="form-akun" method="POST" action="{{ route('akun.store') }}" class="pl-panel pl-isian-pil max-w-[60rem]" aria-labelledby="judul-akun">
            @csrf
            <h2 class="pl-panel__title" id="judul-akun">Informasi Akun</h2>
            <div class="pl-fields">
                <div class="pl-field">
                    <label class="pl-field-label" for="name">Nama Lengkap{!! $wajib !!}</label>
                    <input class="pl-input" id="name" name="name" value="{{ old('name') }}" maxlength="100" required autofocus>
                </div>
                <div class="pl-field">
                    <label class="pl-field-label" for="username">Nama Pengguna{!! $wajib !!}</label>
                    <input class="pl-input" id="username" name="username" value="{{ old('username') }}" minlength="5" maxlength="50" pattern="{{ \App\Http\Controllers\AkunController::POLA_USERNAME }}" title="{{ \App\Http\Controllers\AkunController::PESAN_USERNAME }}" autocomplete="off" required aria-describedby="username-hint">
                    <div class="pl-field-hint" id="username-hint">Dipakai untuk masuk. Minimal 5 karakter: huruf kecil, angka, titik, - atau _ tanpa spasi, misalnya budi.santoso. Gunakan identitas personal, bukan nama role (admin, perawat, dokter, ...).</div>
                </div>
                @include('manajemen-akun.partials.pilih-role', ['terpilih' => old('role')])
                <div class="pl-field">
                    <label class="pl-field-label" for="password">Kata Sandi{!! $wajib !!}</label>
                    <input class="pl-input" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required aria-describedby="password-hint">
                    <div class="pl-field-hint" id="password-hint">Minimal 8 karakter dengan kombinasi huruf dan angka.</div>
                </div>
                <div class="pl-field">
                    <label class="pl-field-label" for="password_confirmation">Verifikasi Kata Sandi{!! $wajib !!}</label>
                    <input class="pl-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>
            </div>
            <div class="pl-form-actions">
                <button type="button" form="form-akun" data-konfirmasi="konfirmasi-tambah" class="pl-btn pl-btn-primary">Tambah Akun</button>
            </div>
        </form>
    </main>

    @include('partials.konfirmasi', [
        'id' => 'konfirmasi-tambah', 'nada' => 'primary', 'ikon' => 'tambah',
        'judul' => 'Tambah Akun', 'pesan' => 'Apakah anda menyetujui untuk menambahkan akun berikut?',
        'tombol' => 'Tambah', 'form' => 'form-akun',
    ])

</body>
</html>
