<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Footer dasar kartu, judul tab, dan nama sekolah di sidebar (Task 11.1, ui-ux bagian 2 dan 6).
 */
class FooterDanJudulTabTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $nilai
     */
    private function atur(array $nilai): void
    {
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), $nilai);
    }

    public function test_judul_tab_memakai_nama_halaman_telaga_dan_nama_sekolah(): void
    {
        $this->atur(['nama_aplikasi' => 'TELAGA', 'nama_sekolah' => 'RA Al Kautsar']);

        $pengaturan = app(Pengaturan::class);
        $this->assertSame('Murid · TELAGA RA Al Kautsar', $pengaturan->judulTab('Murid'));
        $this->assertSame('TELAGA RA Al Kautsar', $pengaturan->judulTab());
        $this->assertSame('Murid · TELAGA RA Al Kautsar', $pengaturan->judulTab('<b>Murid</b>'));
    }

    public function test_judul_tab_tanpa_nama_sekolah_hanya_nama_aplikasi(): void
    {
        $this->assertSame('Murid · TELAGA', app(Pengaturan::class)->judulTab('Murid'));
    }

    public function test_judul_tab_halaman_panel_staf(): void
    {
        $this->atur(['nama_aplikasi' => 'TELAGA', 'nama_sekolah' => 'RA Al Kautsar']);

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf/murid')
            ->assertOk()
            ->assertSee('<title>Murid · TELAGA RA Al Kautsar</title>', false);
    }

    public function test_judul_tab_halaman_masuk_dan_portal(): void
    {
        $this->atur(['nama_aplikasi' => 'TELAGA', 'nama_sekolah' => 'RA Al Kautsar']);

        $this->get('/login')->assertSee(' · TELAGA RA Al Kautsar</title>', false);
    }

    public function test_footer_dan_nama_sekolah_di_sidebar_panel_staf(): void
    {
        $this->atur(['nama_aplikasi' => 'TELAGA', 'nama_sekolah' => 'RA Al Kautsar']);

        $tahun = now()->year;
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf/murid')
            ->assertOk()
            ->assertSee('telaga-footer', false)
            ->assertSee("&copy; {$tahun} RA Al Kautsar", false)
            ->assertSee('TELAGA - Teknologi Layanan Akademik &amp; Guru Al Kautsar', false)
            ->assertSee('Hak cipta dilindungi.')
            ->assertSee('telaga-merek-sekolah', false);
    }

    public function test_footer_dan_judul_tab_halaman_portal_wali(): void
    {
        $this->atur(['nama_aplikasi' => 'TELAGA', 'nama_sekolah' => 'RA Al Kautsar']);

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())
            ->get('/portal')
            ->assertOk()
            ->assertSee('telaga-footer', false)
            ->assertSee('RA Al Kautsar')
            ->assertSee(' · TELAGA RA Al Kautsar</title>', false);
    }

    public function test_footer_tanpa_nama_sekolah_tetap_tampil(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf/murid')
            ->assertOk()
            ->assertSee('telaga-footer', false)
            ->assertDontSee('telaga-merek-sekolah', false);
    }
}
