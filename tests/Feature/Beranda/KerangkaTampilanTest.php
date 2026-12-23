<?php

namespace Tests\Feature\Beranda;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Memastikan tiga kerangka tampilan (halaman publik, portal wali, panel staf) terbuka
 * untuk yang berhak dan menutup pintu bagi yang tidak berhak.
 */
class KerangkaTampilanTest extends TestCase
{
    use RefreshDatabase;

    /** Alamat portal wali beserta menu navigasi bawahnya. */
    private const MENU_PORTAL = ['Beranda', 'Tagihan', 'Absensi', 'Rapor', 'Akun'];

    /**
     * Wali yang punya anak berstatus Aktif, sehingga portal menampilkan lima menu (ui 6).
     */
    private function waliAnakAktif(): Akun
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach(Murid::factory()->create()->id);

        return $wali;
    }

    public function test_landing_page_terbuka_dengan_warna_sekolah_dan_sakelar_mode_gelap(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-tema="sekolah"', false)
            ->assertSee('aria-label="Mode gelap"', false)
            ->assertSee("localStorage.getItem('filament:theme:mode')", false)
            ->assertSee('Masuk');
    }

    public function test_halaman_tidak_memuat_huruf_dari_layanan_luar(): void
    {
        foreach (['/', '/login'] as $alamat) {
            $isi = $this->get($alamat)->assertOk()->getContent();

            $this->assertStringNotContainsString('fonts.googleapis.com', $isi, $alamat);
            $this->assertStringNotContainsString('fonts.bunny.net', $isi, $alamat);
            $this->assertStringNotContainsString('fonts.gstatic.com', $isi, $alamat);
        }
    }

    public function test_huruf_plus_jakarta_sans_ikut_dibangun_ke_public_build(): void
    {
        $berkas = file_get_contents(public_path('build/manifest.json'));

        $this->assertStringContainsString('plus-jakarta-sans', $berkas);
    }

    public function test_tamu_yang_membuka_portal_dikirim_ke_halaman_login(): void
    {
        foreach (['portal', 'portal/tagihan', 'portal/absensi', 'portal/rapor', 'portal/akun'] as $alamat) {
            $this->get($alamat)->assertRedirect(route('login'));
        }
    }

    public function test_akun_yang_login_melihat_portal_dengan_lima_menu(): void
    {
        $this->actingAs($this->waliAnakAktif());

        foreach (['portal', 'portal/tagihan', 'portal/absensi', 'portal/rapor', 'portal/akun'] as $alamat) {
            $respons = $this->get($alamat)->assertOk()->assertSee('aria-label="Menu utama"', false);

            foreach (self::MENU_PORTAL as $menu) {
                $respons->assertSee($menu);
            }
        }
    }

    public function test_menu_portal_yang_sedang_dibuka_ditandai(): void
    {
        $this->actingAs($this->waliAnakAktif());

        // Satu di sidebar PC, satu di menu bawah ponsel, dan satu di remah roti (Task 14.24).
        $isi = (string) $this->get('portal/tagihan')->getContent();
        $this->assertSame(3, substr_count($isi, 'aria-current="page"'));
        $this->assertMatchesRegularExpression('/href="[^"]*portal\/tagihan"\s+aria-current="page"/', $isi);
    }

    public function test_portal_memakai_warna_telaga_bukan_warna_sekolah(): void
    {
        $this->actingAs(Akun::factory()->create());

        $this->get('portal')->assertSee('data-tema="telaga"', false);
    }

    public function test_tamu_yang_membuka_panel_staf_dikirim_ke_login(): void
    {
        $this->get('/staf')->assertRedirect(route('login'));
    }

    public function test_akun_aktif_membuka_beranda_panel_staf(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());

        $this->get('/staf')
            ->assertOk()
            ->assertSee('Beranda')
            ->assertSee('Total tunggakan');
    }

    public function test_akun_belum_aktif_dan_nonaktif_dikeluarkan_dari_panel_staf(): void
    {
        $this->actingAs(Akun::factory()->belumAktif()->berperan(PeranBawaan::Operator)->create());
        $this->get('/staf')->assertRedirect(route('login'));

        $this->actingAs(Akun::factory()->nonaktif()->berperan(PeranBawaan::Operator)->create());
        $this->get('/staf')->assertRedirect(route('login'));
    }
}
