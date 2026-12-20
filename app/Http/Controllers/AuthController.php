<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // Akun nonaktif diperlakukan sama dengan akun yang tidak ada.
        $user = User::whereNull('nonaktif_at')
            ->where(fn ($q) => $q->where('username', $credentials['username'])->orWhere('email', $credentials['username']))
            ->first();

        // Akun tidak ada tetap menjalankan bcrypt (biaya make = check, mengikuti BCRYPT_ROUNDS)
        // agar waktu respons tidak membocorkan nama pengguna yang valid. Nilai tetap: biaya bcrypt tidak bergantung
        // panjang masukan, dan sandi > BCRYPT_LIMIT tidak memicu galat 500 yang membedakan akun tidak ada.
        if (! $user) {
            Hash::make('akun-tidak-ada');
        }

        // Galat di kolom kata sandi: nama pengguna tetap terisi dan fokus pindah ke kata sandi untuk diketik ulang
        if (! $user || ! Auth::attempt(['id' => $user->id, 'password' => $credentials['password']])) {
            throw ValidationException::withMessages([
                'password' => 'Nama pengguna atau kata sandi salah.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** Pengaturan: pengguna mengganti kata sandinya sendiri. Berhasil → dashboard dengan popup; akun baru disambut tutorial. */
    public function ubahSandi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ], ['current_password.current_password' => 'Kata sandi saat ini salah.', 'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.'],
            ['current_password' => 'kata sandi saat ini', 'password' => 'kata sandi baru']);

        $user = $request->user();
        // Akun lama yang sandinya diatur ulang admin juga wajib mengganti sandi, tetapi sudah pernah tercatat menggantinya sendiri
        $akunBaru = $user->wajib_ganti_sandi && LogAktivitas::where(['user_id' => $user->id, 'sumber_daya' => 'Pengaturan'])->doesntExist();
        $user->forceFill([
            'password' => $data['password'], 'remember_token' => Str::random(60),
            'wajib_ganti_sandi' => false,
        ])->save();
        LogAktivitas::catat('Edit', 'Pengaturan', "Akun {$user->username} mengubah kata sandinya sendiri.");

        if ($akunBaru) {
            return redirect()->route('dashboard')->with('tutorial', true);
        }

        return redirect()->route('dashboard')->with('popup', [
            'judul' => 'Kata sandi berhasil diubah',
            'pesan' => 'Gunakan kata sandi baru saat masuk berikutnya. Perangkat lain yang memakai akun ini sudah dikeluarkan.',
            'tombol' => 'Lanjut ke Dashboard',
        ]);
    }

    /** Konfirmasi ulang kata sandi sebelum aksi admin berisiko tinggi (middleware password.confirm). */
    public function konfirmasiSandi(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']],
            ['password.current_password' => 'Kata sandi salah.'], ['password' => 'kata sandi']);

        $request->session()->passwordConfirmed();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
