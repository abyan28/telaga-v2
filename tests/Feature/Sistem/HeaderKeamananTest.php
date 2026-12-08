<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Http\Middleware\HeaderKeamanan;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Header keamanan, HTTPS wajib, HSTS, dan cookie Secure (arsi 4, Keamanan dasar; spec 10.1).
 */
class HeaderKeamananTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Memastikan tiga header dasar terpasang.
     *
     * @param  TestResponse<Response>  $respons
     */
    private function assertHeaderDasar(TestResponse $respons): void
    {
        $respons->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_header_dasar_ada_di_halaman_publik_portal_panel_staf_dan_halaman_galat(): void
    {
        $this->assertHeaderDasar($this->get('/')->assertOk());
        $this->assertHeaderDasar($this->get('/login')->assertOk());
        $this->assertHeaderDasar($this->get('/halaman-yang-tidak-ada')->assertNotFound());

        $staf = Akun::factory()->berperan(PeranBawaan::Admin, PeranBawaan::Wali)->create();
        $this->assertHeaderDasar($this->actingAs($staf)->get('/staf')->assertOk());
        $this->assertHeaderDasar($this->actingAs($staf)->get('/portal')->assertSuccessful());
        $this->assertHeaderDasar($this->actingAs($staf)->post('/logout')->assertRedirect('/login'));
    }

    public function test_lokal_tanpa_pengalihan_https_dan_tanpa_hsts(): void
    {
        config(['app.url' => 'http://localhost']);

        $this->assertFalse(HeaderKeamanan::httpsWajib());
        $this->get('http://localhost/login')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hosting_https_mengalihkan_http_dan_mengirim_hsts(): void
    {
        config(['app.url' => 'https://telaga.test']);

        $this->assertTrue(HeaderKeamanan::httpsWajib());
        $this->get('http://localhost/login?asal=1')->assertStatus(301)->assertRedirect('https://localhost/login?asal=1');
        // Selain GET memakai 308 agar metode dan isinya tidak berubah.
        $this->post('http://localhost/logout')->assertStatus(308)->assertRedirect('https://localhost/logout');

        $respons = $this->get('https://localhost/login')->assertOk()->assertHeader('Strict-Transport-Security', HeaderKeamanan::HSTS);
        $this->assertHeaderDasar($respons);
    }

    public function test_cookie_sesi_bertanda_secure_jika_app_url_https(): void
    {
        $this->assertTrue($this->konfigurasiSesi('https://telaga.test', null)['secure']);
        $this->assertFalse($this->konfigurasiSesi('http://localhost', null)['secure']);
        // Isian .env tetap dapat menimpanya.
        $this->assertFalse($this->konfigurasiSesi('https://telaga.test', 'false')['secure']);
        $this->assertTrue($this->konfigurasiSesi('http://localhost', 'true')['secure']);
    }

    /**
     * Membaca config/session.php dengan APP_URL dan SESSION_SECURE_COOKIE tertentu, lalu mengembalikan isi lingkungan.
     *
     * @return array<string, mixed>
     */
    private function konfigurasiSesi(string $appUrl, ?string $secure): array
    {
        $simpan = [];

        foreach (['APP_URL' => $appUrl, 'SESSION_SECURE_COOKIE' => $secure] as $nama => $nilai) {
            $simpan[$nama] = [$_SERVER[$nama] ?? null, $_ENV[$nama] ?? null];
            unset($_SERVER[$nama], $_ENV[$nama]);

            if ($nilai !== null) {
                $_SERVER[$nama] = $_ENV[$nama] = $nilai;
            }
        }

        try {
            return require config_path('session.php');
        } finally {
            foreach ($simpan as $nama => [$server, $env]) {
                unset($_SERVER[$nama], $_ENV[$nama]);

                if ($server !== null) {
                    $_SERVER[$nama] = $server;
                }

                if ($env !== null) {
                    $_ENV[$nama] = $env;
                }
            }
        }
    }
}
