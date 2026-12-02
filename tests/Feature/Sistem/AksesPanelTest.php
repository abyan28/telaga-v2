<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Panel staf hanya untuk akun aktif yang punya peran staf.
 */
class AksesPanelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function peranStaf(): array
    {
        return [
            'Admin' => [PeranBawaan::Admin],
            'Operator' => [PeranBawaan::Operator],
            'Kepala RA' => [PeranBawaan::KepalaRa],
            'Bendahara' => [PeranBawaan::Bendahara],
            'Guru' => [PeranBawaan::Guru],
        ];
    }

    #[DataProvider('peranStaf')]
    public function test_akun_aktif_berperan_staf_membuka_panel(PeranBawaan $kode): void
    {
        $this->actingAs(Akun::factory()->berperan($kode)->create())->get('/staf')->assertOk();
    }

    public function test_guru_yang_juga_wali_membuka_panel(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create())->get('/staf')->assertOk();
    }

    public function test_akun_yang_hanya_wali_ditolak(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())->get('/staf')->assertForbidden();
    }

    public function test_akun_tanpa_peran_ditolak(): void
    {
        $this->actingAs(Akun::factory()->create())->get('/staf')->assertForbidden();
    }
}
