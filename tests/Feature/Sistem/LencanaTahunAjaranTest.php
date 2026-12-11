<?php

namespace Tests\Feature\Sistem;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\LencanaTahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Lencana tahun ajaran di bilah atas panel staf (Task 11.15): hanya tampilan, tanpa saringan data.
 */
class LencanaTahunAjaranTest extends TestCase
{
    use DataAkademikUji;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tahun_aktif_di_dalam_semester_menampilkan_tahun_dan_semester(): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);

        $isi = LencanaTahunAjaran::untuk(Carbon::parse('2026-09-01'));

        $this->assertSame(['ada' => true, 'tahun' => '2026/2027', 'semester' => 'Ganjil'], $isi);
        $this->assertSame('Genap', LencanaTahunAjaran::untuk(Carbon::parse('2027-02-01'))['semester']);
    }

    public function test_batas_semester_ikut_dihitung(): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);

        $this->assertSame('Ganjil', LencanaTahunAjaran::untuk(Carbon::parse('2026-07-12'))['semester']);
        $this->assertSame('Ganjil', LencanaTahunAjaran::untuk(Carbon::parse('2026-12-18 15:00'))['semester']);
    }

    public function test_di_luar_rentang_semester_hanya_menampilkan_tahun(): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);

        $isi = LencanaTahunAjaran::untuk(Carbon::parse('2026-12-28'));

        $this->assertTrue($isi['ada']);
        $this->assertSame('2026/2027', $isi['tahun']);
        $this->assertNull($isi['semester']);
    }

    public function test_tanpa_tahun_aktif_lencana_menandai_belum_ada(): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Disiapkan);
        $this->buatTahun(2025, StatusTahunAjaran::Selesai);

        $this->assertFalse(LencanaTahunAjaran::untuk()['ada']);
    }

    public function test_lencana_tampil_di_halaman_panel_staf(): void
    {
        Carbon::setTestNow('2026-09-01 09:00:00');
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create())
            ->get('/staf')
            ->assertOk()
            ->assertSee('telaga-lencana-ta', false)
            ->assertSee('2026/2027')
            ->assertSee('Ganjil')
            ->assertDontSee('Belum ada tahun aktif');
    }

    public function test_tanpa_tahun_aktif_admin_melihat_peringatan_bertaut_ke_tahun_ajaran(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf')
            ->assertOk()
            ->assertSee('Belum ada tahun aktif')
            ->assertSee('telaga-lencana-ta-peringatan', false)
            ->assertSee('href="'.url('/staf/tahun-ajaran-dan-kelas/tahun-ajaran').'"', false);
    }

    public function test_tanpa_tahun_aktif_peran_tanpa_izin_melihat_peringatan_tanpa_tautan(): void
    {
        $respons = $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create())->get('/staf');

        $respons->assertOk()->assertSee('Belum ada tahun aktif');
        $this->assertStringNotContainsString('title="Buka halaman Tahun Ajaran"', $respons->getContent());
    }
}
