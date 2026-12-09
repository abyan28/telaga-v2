<?php

namespace Tests\Feature\Sistem;

use App\Support\AlamatSitus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pemisahan alamat landing page dan sistem (Task 11.10): dua host palsu (landing `contoh.test`, sistem
 * `telaga.contoh.test`) untuk pengalihan, tautan lintas host, dan cookie tanpa domain.
 */
class PemisahanAlamatTest extends TestCase
{
    use RefreshDatabase;

    private const LANDING = 'https://contoh.test';

    private const SISTEM = 'https://telaga.contoh.test';

    /**
     * Middleware membaca pengaturan saat permintaan datang, jadi dua host cukup dipasang lewat konfigurasi.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('telaga.alamat_landing', self::LANDING);
        config()->set('app.url', self::SISTEM);
    }

    public function test_pembantu_alamat_mengenali_dua_host(): void
    {
        $this->assertTrue(AlamatSitus::terpisah());
        $this->assertSame('contoh.test', AlamatSitus::hostLanding());
        $this->assertSame('telaga.contoh.test', AlamatSitus::hostSistem());
        $this->assertSame('https://contoh.test/berita', AlamatSitus::urlLanding('berita'));
        $this->assertSame('https://telaga.contoh.test/login', AlamatSitus::urlSistem('/login'));
        $this->assertTrue(AlamatSitus::jalurLanding('/'));
        $this->assertTrue(AlamatSitus::jalurLanding('/berita/abc'));
        $this->assertFalse(AlamatSitus::jalurLanding('/login'));
        $this->assertFalse(AlamatSitus::jalurLanding('/beritaku'));
    }

    public function test_landing_hidup_di_host_utama_dan_tombol_masuk_menuju_host_sistem(): void
    {
        $this->get(self::LANDING.'/')
            ->assertOk()
            ->assertSee('href="'.self::SISTEM.'/login"', false);

        $this->get(self::LANDING.'/berita')->assertOk();
    }

    public function test_jalur_sistem_di_host_landing_dialihkan_ke_host_sistem_beserta_query(): void
    {
        $this->get(self::LANDING.'/login')->assertStatus(301)->assertRedirect(self::SISTEM.'/login');
        $this->get(self::LANDING.'/staf/murid?cari=abc')->assertStatus(301)->assertRedirect(self::SISTEM.'/staf/murid?cari=abc');
        $this->get(self::LANDING.'/portal/tagihan')->assertStatus(301)->assertRedirect(self::SISTEM.'/portal/tagihan');
    }

    public function test_beranda_host_sistem_dialihkan_ke_halaman_masuk_dan_jalur_landing_ke_host_utama(): void
    {
        $this->get(self::SISTEM.'/')->assertRedirect(self::SISTEM.'/login');
        $this->get(self::SISTEM.'/berita')->assertStatus(301)->assertRedirect(self::LANDING.'/berita');
        $this->get(self::SISTEM.'/berita/judul-berita')->assertStatus(301)->assertRedirect(self::LANDING.'/berita/judul-berita');
    }

    public function test_sistem_hidup_di_host_sistem_dan_halaman_masuk_menautkan_logo_ke_landing(): void
    {
        $this->get(self::SISTEM.'/login')
            ->assertOk()
            ->assertSee('href="'.self::LANDING.'/"', false);

        $this->get(self::SISTEM.'/staf')->assertRedirect(self::SISTEM.'/login');
        $this->get(self::SISTEM.'/jalur-tidak-ada')->assertNotFound();
    }

    public function test_cookie_sesi_tidak_diberi_domain_agar_hanya_berlaku_di_host_sistem(): void
    {
        $respons = $this->get(self::SISTEM.'/login')->assertOk();
        $cookie = $respons->headers->getCookies();

        $this->assertNotEmpty($cookie);

        foreach ($cookie as $satu) {
            $this->assertNull($satu->getDomain(), $satu->getName());
        }

        $this->assertNull(config('session.domain'));
    }

    public function test_host_lain_dibiarkan_dan_pemeriksaan_kesehatan_hidup_di_kedua_host(): void
    {
        $this->get('https://lain.test/login')->assertOk();
        $this->get('https://lain.test/berita')->assertOk();
        $this->get(self::LANDING.'/up')->assertOk();
        $this->get(self::SISTEM.'/up')->assertOk();
    }

    public function test_metode_selain_get_di_host_yang_salah_ditolak(): void
    {
        $this->post(self::LANDING.'/logout')->assertNotFound();
    }
}
