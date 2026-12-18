<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_kosong_menampilkan_semua_galat_berbahasa_indonesia_di_bawah_kolomnya(): void
    {
        $this->from(route('login'))->post(route('login.store'), [])->assertRedirect(route('login'));

        $this->get(route('login'))->assertOk()
            ->assertSee('Nama pengguna wajib diisi.')
            ->assertSee('Kata sandi wajib diisi.')
            ->assertSee('id="username-galat"', false)
            ->assertSee('aria-describedby="username-galat"', false)
            ->assertSee('id="password-galat"', false)
            ->assertSee('aria-describedby="password-galat"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('novalidate', false);
    }

    public function test_gagal_masuk_galat_di_kata_sandi_dan_fokus_pindah_ke_kata_sandi(): void
    {
        User::factory()->create(['username' => 'budi']);

        $this->from(route('login'))->post(route('login.store'), ['username' => 'budi', 'password' => 'salah123'])
            ->assertSessionHasErrors(['password' => 'Nama pengguna atau kata sandi salah.']);

        $halaman = $this->get(route('login'))->assertOk()->assertSee('value="budi"', false)->getContent();
        $this->assertMatchesRegularExpression('/id="password"[^>]*autofocus/', $halaman);
        $this->assertDoesNotMatchRegularExpression('/id="username"[^>]*autofocus/', $halaman);
    }

    public function test_percobaan_masuk_dibatasi_per_nama_pengguna(): void
    {
        User::factory()->create(['username' => 'budi']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['username' => 'budi', 'password' => 'salah123'])->assertSessionHasErrors('password');
        }
        // Percobaan ke-6 dalam semenit ditolak, walau kata sandinya benar
        $this->post(route('login.store'), ['username' => 'budi', 'password' => 'password'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_fitur_lupa_kata_sandi_tidak_tersedia(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('Lupa kata sandi');
        $this->get('/lupa-password')->assertNotFound();
    }
}
