<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

/**
 * Verifikasi perbaikan audit OWASP WSTG v4.2 untuk bagian:
 * 4.1 Information Gathering (WSTG-INFO-01/02/04/05),
 * 4.4 Authentication Testing (WSTG-ATHN-01/03/04/06),
 * 4.7 Input Validation Testing (WSTG-INPV-01/02/04/05/14/17),
 * 4.10 Business Logic Testing (WSTG-BUSL-04/05/07).
 */
class AuditRemediasiWstgTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_keamanan_dan_meta_noindex_aktif_tanpa_x_powered_by(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy')
            ->assertHeaderMissing('X-Powered-By')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_robots_txt_dan_berkas_ilustrasi_bot_serta_skrip_deploy(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertNotFalse($robots);
        $this->assertStringContainsString('Disallow: /', $robots);

        $this->assertFileDoesNotExist(public_path('ilustrasi-manajemen-bot.html'));
        $this->assertFileExists(base_path('docs/ilustrasi-manajemen-bot.html'));

        $skrip = file_get_contents(base_path('deploy/server-setup.sh'));
        $this->assertNotFalse($skrip);
        $this->assertStringContainsString('server_tokens off;', $skrip);
        $this->assertStringContainsString('fastcgi_hide_header X-Powered-By;', $skrip);
        $this->assertStringContainsString('expose_php = Off', $skrip);
        $this->assertStringContainsString('default_server;', $skrip);
        $this->assertStringNotContainsString('poli.jembatanlayang.cloud', $skrip);
    }

    public function test_dompdf_menonaktifkan_javascript_php_dan_remote(): void
    {
        $this->assertFalse(config('dompdf.options.enable_javascript'));
        $this->assertFalse(config('dompdf.options.enable_php'));
        $this->assertFalse(config('dompdf.options.enable_remote'));
    }

    public function test_parameter_array_tidak_memicu_http_500_pada_lima_endpoint(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/dashboard?periode[]=hari-ini')->assertOk();
        $this->actingAs($admin)->get('/data-taruna?q[]=abc')->assertRedirect();
        $this->actingAs($admin)->get('/data-pegawai?q[]=abc')->assertRedirect();
        $this->actingAs($admin)->get('/manajemen-akun?q[]=abc')->assertRedirect();
        $this->actingAs($admin)->get('/log?waktu[]=hari-ini')->assertRedirect();
    }

    public function test_csp_hanya_mengizinkan_dev_server_vite_di_lingkungan_lokal(): void
    {
        $berkasHot = tempnam(sys_get_temp_dir(), 'hot');
        file_put_contents($berkasHot, 'http://127.0.0.1:5173');
        Vite::useHotFile($berkasHot);

        $this->assertStringNotContainsString('5173', $this->get(route('login'))->headers->get('Content-Security-Policy'));

        $this->app['env'] = 'local';

        $this->assertStringContainsString(
            "style-src 'self' http://127.0.0.1:5173",
            $this->get(route('login'))->headers->get('Content-Security-Policy'),
        );

        unlink($berkasHot);
    }

    public function test_host_header_asing_ditolak_dengan_http_400(): void
    {
        $this->withHeaders(['Host' => 'penyerang.example'])
            ->get('/login')
            ->assertStatus(400);
    }

    public function test_ekspor_pdf_dibatasi_rate_limiter_throttle_ekspor(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($admin)->get(route('laporan-kesehatan.ekspor'))->assertOk();
        }

        $this->actingAs($admin)->get(route('laporan-kesehatan.ekspor'))->assertStatus(429);
    }
}
