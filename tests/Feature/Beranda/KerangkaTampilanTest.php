<?php

namespace Tests\Feature\Beranda;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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
        foreach (['/', '/staf/login'] as $alamat) {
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
            $this->get($alamat)->assertRedirect(route('filament.staf.auth.login'));
        }
    }

    public function test_akun_yang_login_melihat_portal_dengan_lima_menu(): void
    {
        $this->actingAs(Akun::factory()->create());

        foreach (['portal', 'portal/tagihan', 'portal/absensi', 'portal/rapor', 'portal/akun'] as $alamat) {
            $respons = $this->get($alamat)->assertOk()->assertSee('aria-label="Menu utama"', false);

            foreach (self::MENU_PORTAL as $menu) {
                $respons->assertSee($menu);
            }
        }
    }

    public function test_menu_portal_yang_sedang_dibuka_ditandai(): void
    {
        $this->actingAs(Akun::factory()->create());

        $this->get('portal/tagihan')->assertSee('aria-current="page"', false);
        $this->assertSame(1, substr_count($this->get('portal/tagihan')->getContent(), 'aria-current="page"'));
    }

    public function test_portal_memakai_warna_telaga_bukan_warna_sekolah(): void
    {
        $this->actingAs(Akun::factory()->create());

        $this->get('portal')->assertSee('data-tema="telaga"', false);
    }

    public function test_tamu_yang_membuka_panel_staf_dikirim_ke_login(): void
    {
        $this->get('/staf')->assertRedirect(route('filament.staf.auth.login'));
    }

    public function test_halaman_login_panel_staf_terbuka(): void
    {
        $this->get('/staf/login')->assertOk();
    }

    public function test_akun_aktif_membuka_beranda_panel_staf(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        $this->get('/staf')
            ->assertOk()
            ->assertSee('Beranda')
            ->assertSee('Selamat datang di');
    }

    public function test_akun_belum_aktif_dan_nonaktif_ditolak_dari_panel_staf(): void
    {
        $this->actingAs(Akun::factory()->belumAktif()->berperan(PeranBawaan::Operator)->create());
        $this->get('/staf')->assertForbidden();

        $this->actingAs(Akun::factory()->nonaktif()->berperan(PeranBawaan::Operator)->create());
        $this->get('/staf')->assertForbidden();
    }

    public function test_login_panel_staf_berjalan_dengan_tabel_akun(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Operator)->create(['email' => 'budi@example.com']);

        Livewire::test(Login::class)
            ->fillForm(['email' => 'budi@example.com', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($akun);
    }

    public function test_login_panel_staf_gagal_dengan_kata_sandi_salah(): void
    {
        Akun::factory()->create(['email' => 'budi@example.com']);

        Livewire::test(Login::class)
            ->fillForm(['email' => 'budi@example.com', 'password' => 'salah'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }
}
