<?php

namespace Tests\Feature;

use App\Http\Controllers\TutorialController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TutorialTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: list<string>}> */
    public static function babPerPeran(): array
    {
        $medis = ['menu', 'dashboard', 'laporan', 'tambah-keluhan', 'riwayat', 'pemeriksaan', 'klb', 'pengaturan'];

        return [
            'admin' => ['admin', ['menu', 'dashboard', 'laporan', 'tambah-keluhan', 'tambah-konseling', 'riwayat', 'pemeriksaan', 'klb', 'taruna', 'pegawai', 'akun', 'log', 'pengaturan']],
            'perawat' => ['perawat', $medis],
            'dokter' => ['dokter', $medis],
            'psikolog' => ['psikolog', ['menu', 'dashboard', 'laporan', 'tambah-konseling', 'riwayat', 'pengaturan']],
            'asisten kesehatan' => ['asisten_kesehatan', ['menu', 'dashboard', 'laporan', 'pengaturan']],
            'pengasuh' => ['pengasuh', ['menu', 'dashboard', 'laporan', 'pemeriksaan', 'pengaturan']],
        ];
    }

    /**
     * Daftar bab sesuai peran, dan setiap bab yang ditawarkan memang bisa dibuka peran itu (gate naskah = gate route).
     *
     * @param  list<string>  $bab
     */
    #[DataProvider('babPerPeran')]
    public function test_bab_tutorial_sesuai_peran_dan_halamannya_bisa_dibuka(string $peran, array $bab): void
    {
        $this->actingAs(User::factory()->create(['role' => $peran]));

        $isi = $this->get(route('dashboard'))->assertOk()->getContent();
        preg_match_all('/data-bab="([^"]+)"/', $isi, $cocok);
        $this->assertSame($bab, $cocok[1]);
        $this->assertSame([], array_diff($bab, array_keys($this->getJson(route('tutorial'))->assertOk()->json())), 'Setiap bab di daftar harus punya naskah.');

        foreach ($bab as $kunci) {
            $route = config("tutorial.$kunci.route")[0];
            if ($route !== '*') {
                $this->get(route($route))->assertOk();
            }
        }
    }

    public function test_tombol_tutorial_ada_tepat_di_atas_pengaturan(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'perawat']))
            ->get(route('laporan-kesehatan.index'))
            ->assertOk()
            ->assertSeeInOrder(['class="pl-side__foot"', 'id="tombol-tutorial"', 'data-tip="Buka pengaturan"', 'data-tip="Keluar"'], false);
    }

    public function test_bab_rincian_hanya_ditawarkan_di_halamannya(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('akun.index'))->assertOk()->assertDontSee('data-bab="rincian-akun"', false);
        $this->get(route('akun.show', $admin))->assertOk()->assertSee('data-bab="rincian-akun"', false);
    }

    public function test_akun_baru_disambut_tutorial_sekali_setelah_mengganti_sandi_dari_admin(): void
    {
        $akun = User::factory()->create(['role' => 'perawat', 'name' => 'Sari "Dewi"']);
        $akun->forceFill(['wajib_ganti_sandi' => true])->save();

        $this->actingAs($akun)->get(route('pengaturan'))->assertOk()->assertDontSee('data-sambut', false);
        $this->getJson(route('tutorial'))->assertOk()->assertJsonStructure(['pengaturan']); // tombol Tutorial tetap berguna di halaman ganti sandi
        $this->put(route('pengaturan.sandi'), ['current_password' => 'password', 'password' => 'sandiBaru1', 'password_confirmation' => 'sandiBaru1'])
            ->assertRedirect(route('dashboard'))->assertSessionMissing('popup');
        $this->get(route('dashboard'))->assertOk()->assertSee('data-sambut="Sari &quot;Dewi&quot;"', false);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-sambut', false);

        // Sandi akun lama diatur ulang admin: tetap wajib ganti, tetapi tidak disambut lagi
        $akun->refresh()->forceFill(['wajib_ganti_sandi' => true])->save();
        $this->put(route('pengaturan.sandi'), ['current_password' => 'sandiBaru1', 'password' => 'sandiBaru2', 'password_confirmation' => 'sandiBaru2'])
            ->assertSessionHas('popup.judul', 'Kata sandi berhasil diubah')->assertSessionMissing('tutorial');
    }

    public function test_naskah_hanya_untuk_yang_sudah_masuk_dan_berisi_bab_yang_boleh_dibuka(): void
    {
        $this->getJson(route('tutorial'))->assertUnauthorized();

        $naskah = $this->actingAs(User::factory()->create(['role' => 'pengasuh', 'name' => 'Budi']))
            ->getJson(route('tutorial'))->assertOk();
        $naskah->assertJsonPath('menu.0.1', 'Halo, Budi!')->assertJsonMissingPath('akun')->assertJsonMissingPath('tambah-keluhan');
    }

    public function test_semua_route_dan_bentuk_langkah_di_naskah_benar(): void
    {
        foreach (TutorialController::POSE as $pose) {
            $this->assertFileExists(public_path("images/mentor/$pose.webp"));
        }
        foreach (config('tutorial') as $kunci => $bab) {
            foreach ($bab['route'] as $route) {
                $this->assertTrue($route === '*' || Route::has($route), "Route $route pada bab $kunci tidak ada.");
            }
            foreach ($bab['langkah'] as $langkah) {
                $this->assertGreaterThanOrEqual(3, count($langkah), "Langkah pada bab $kunci kurang lengkap.");
                $this->assertNotSame('', trim($langkah[1]).trim($langkah[2]));
                $this->assertContains($langkah['pose'] ?? 'petunjuk', TutorialController::POSE, "Pose langkah '{$langkah[1]}' pada bab $kunci tidak ada.");
            }
        }
    }
}
