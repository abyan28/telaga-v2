<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\AturPeranAkun;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Memberikan peran ke akun (alur 1 dan alur 3).
 */
class PeranAkunTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Mengambil id peran bawaan.
     *
     * @return list<int>
     */
    private function id(PeranBawaan ...$daftarKode): array
    {
        return array_map(fn (PeranBawaan $kode) => Peran::bawaan($kode)->id, $daftarKode);
    }

    public function test_admin_mengatur_peran_akun(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $akun = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        app(AturPeranAkun::class)->handle($admin, $akun, $this->id(PeranBawaan::Bendahara, PeranBawaan::Operator));

        $this->assertEqualsCanonicalizing(['bendahara', 'operator'], $akun->fresh()->peran->pluck('kode.value')->all());
        $this->assertTrue($akun->can('pembayaran.catat'));
        $this->assertFalse($akun->can('absensi.catat_kelas'));
    }

    public function test_selain_admin_tidak_dapat_memberi_peran(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->expectException(AuthorizationException::class);

        app(AturPeranAkun::class)->handle($operator, $operator, $this->id(PeranBawaan::Admin));
    }

    public function test_peran_wali_tidak_dapat_dipasang_manual(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $akun = Akun::factory()->create();

        $this->expectException(ValidationException::class);

        app(AturPeranAkun::class)->handle($admin, $akun, $this->id(PeranBawaan::Wali));
    }

    public function test_peran_wali_yang_sudah_ada_dipertahankan(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $akun = Akun::factory()->berperan(PeranBawaan::Wali, PeranBawaan::Guru)->create();

        app(AturPeranAkun::class)->handle($admin, $akun, []);

        $this->assertSame(['wali'], $akun->fresh()->peran->pluck('kode.value')->all());
    }

    public function test_admin_aktif_terakhir_tidak_dapat_melepas_peran_admin(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        Akun::factory()->nonaktif()->berperan(PeranBawaan::Admin)->create();

        try {
            app(AturPeranAkun::class)->handle($admin, $admin, $this->id(PeranBawaan::Operator));
            $this->fail('Admin aktif terakhir seharusnya tidak dapat melepas peran Admin.');
        } catch (ValidationException) {
            $this->assertTrue($admin->fresh()->adalahAdmin());
        }
    }

    public function test_peran_admin_boleh_dilepas_jika_ada_admin_aktif_lain(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $adminLain = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        app(AturPeranAkun::class)->handle($admin, $adminLain, $this->id(PeranBawaan::Operator));

        $this->assertFalse($adminLain->fresh()->adalahAdmin());
    }

    public function test_peran_tidak_dikenal_ditolak(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $this->expectException(ValidationException::class);

        app(AturPeranAkun::class)->handle($admin, $admin, [999999]);
    }
}
