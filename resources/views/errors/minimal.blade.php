{{-- errors/minimal.blade.php — menimpa kerangka halaman error bawaan Laravel (401, 403, 404, 419, 429, 500, 503 semuanya memperluas errors::minimal).
     Permintaan yang ditolak sistem tampil sebagai popup gagal; menutupnya kembali ke halaman asal yang dimuat ulang. Kode status HTTP tetap. --}}
@php
    $kode = ($exception ?? null)?->getStatusCode() ?? 503;
    $alasan = ($exception ?? null)?->getMessage();
    $tunggu = (int) (($exception ?? null)?->getHeaders()['Retry-After'] ?? 60);

    [$judul, $pesan] = match ($kode) {
        // Pesan abort(403, '...') dari controller sudah berbahasa Indonesia; pesan bawaan Gate diganti
        403 => ['Tindakan ditolak', in_array($alasan, ['', null, 'This action is unauthorized.'], true) ? 'Akun Anda tidak punya akses untuk melakukan tindakan ini.' : $alasan],
        404 => ['Data tidak ditemukan', 'Halaman atau data ini tidak ada. Mungkin sudah dihapus oleh pengguna lain.'],
        419 => ['Halaman kedaluwarsa', 'Halaman terlalu lama terbuka sehingga tindakan ini tidak diproses. Silakan ulangi dari halaman yang baru dimuat.'],
        429 => ['Terlalu banyak percobaan', "Tindakan ini dibatasi sementara. Coba lagi dalam $tunggu detik."],
        503 => ['Sistem sedang dirawat', 'SI-Poliklinik belum bisa dipakai untuk sementara. Coba lagi beberapa saat lagi.'],
        default => ['Terjadi kesalahan sistem', 'Tindakan ini gagal diproses. Coba lagi, lalu hubungi admin jika masih terjadi.'],
    };

    // Hanya kembali ke halaman aplikasi sendiri; selain itu ke '/' (login, lalu dashboard bila sudah masuk)
    $asal = (string) request()->headers->get('referer');
    $ke = str_starts_with($asal, url('/').'/') && $asal !== request()->fullUrl() ? $asal : url('/');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['judul' => $judul])
    {{-- Tanpa referer dari sini: bila halaman asal ikut ditolak, popup berikutnya menuju '/' dan tidak berputar --}}
    <meta name="referrer" content="no-referrer">
</head>
<body style="min-height: 100vh; background: var(--cloud)">
    @include('partials.popup-hasil', ['nada' => 'gagal', 'judul' => $judul, 'pesan' => $pesan, 'tombol' => 'Kembali', 'ke' => $ke])
    <noscript><p style="padding: 2rem">{{ $judul }}. {{ $pesan }} <a href="{{ $ke }}">Kembali</a></p></noscript>
</body>
</html>
