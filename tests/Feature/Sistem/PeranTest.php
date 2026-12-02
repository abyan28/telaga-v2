<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\HapusPeran;
use App\Actions\Sistem\SimpanPeran;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Membuat, mengubah, dan menghapus peran (alur 1, Aturan peran dan izin).
 */
class PeranTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Admin)->create();
    }

    public function test_admin_membuat_peran_baru_dengan_izinnya(): void
    {
        $peran = app(SimpanPeran::class)->handle($this->admin(), null, 'Staf TU', ['murid.lihat', 'surat.kelola']);

        $this->assertNull($peran->kode);
        $this->assertFalse($peran->dikunci);

        $akun = Akun::factory()->create();
        $akun->peran()->attach($peran);

        $this->assertTrue($akun->can('surat.kelola'));
        $this->assertTrue($akun->can('murid.lihat'));
        $this->assertFalse($akun->can('murid.ubah'));
        $this->assertTrue($akun->punyaPeranStaf());
    }

    public function test_admin_mengubah_izin_peran_bawaan_yang_tidak_dikunci(): void
    {
        $operator = Peran::bawaan(PeranBawaan::Operator);

        app(SimpanPeran::class)->handle($this->admin(), $operator, 'Operator Sekolah', ['situs.kelola']);

        $akun = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->assertSame('Operator Sekolah', $operator->fresh()->nama);
        $this->assertTrue($akun->can('situs.kelola'));
        $this->assertFalse($akun->can('murid.ubah'));
    }

    public function test_nama_peran_ganda_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        app(SimpanPeran::class)->handle($this->admin(), null, 'Bendahara', []);
    }

    public function test_kode_izin_asing_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        app(SimpanPeran::class)->handle($this->admin(), null, 'Staf TU', ['izin.palsu']);
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function peranDikunci(): array
    {
        return ['Admin' => [PeranBawaan::Admin], 'Wali' => [PeranBawaan::Wali]];
    }

    #[DataProvider('peranDikunci')]
    public function test_peran_dikunci_tidak_dapat_diubah(PeranBawaan $kode): void
    {
        $this->expectException(AuthorizationException::class);

        app(SimpanPeran::class)->handle($this->admin(), Peran::bawaan($kode), 'Nama Baru', []);
    }

    #[DataProvider('peranDikunci')]
    public function test_peran_dikunci_tidak_dapat_dihapus(PeranBawaan $kode): void
    {
        $this->expectException(ValidationException::class);

        app(HapusPeran::class)->handle($this->admin(), Peran::bawaan($kode));
    }

    public function test_peran_yang_masih_dipegang_akun_tidak_dapat_dihapus(): void
    {
        Akun::factory()->berperan(PeranBawaan::Guru)->create();

        try {
            app(HapusPeran::class)->handle($this->admin(), Peran::bawaan(PeranBawaan::Guru));
            $this->fail('Peran yang dipegang akun seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('peran', ['kode' => 'guru']);
        }
    }

    public function test_peran_yang_tidak_dipegang_dihapus_beserta_izinnya(): void
    {
        $admin = $this->admin();
        $peran = app(SimpanPeran::class)->handle($admin, null, 'Staf TU', ['murid.lihat']);

        app(HapusPeran::class)->handle($admin, $peran);

        $this->assertDatabaseMissing('peran', ['id' => $peran->id]);
        $this->assertDatabaseMissing('peran_izin', ['peran_id' => $peran->id]);
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function bukanAdmin(): array
    {
        return [
            'Operator' => [PeranBawaan::Operator],
            'Kepala RA' => [PeranBawaan::KepalaRa],
            'Bendahara' => [PeranBawaan::Bendahara],
            'Guru' => [PeranBawaan::Guru],
            'Wali' => [PeranBawaan::Wali],
        ];
    }

    #[DataProvider('bukanAdmin')]
    public function test_selain_admin_tidak_dapat_mengatur_peran(PeranBawaan $kode): void
    {
        $pelaku = Akun::factory()->berperan($kode)->create();
        $guru = Peran::bawaan(PeranBawaan::Guru);

        $percobaan = [
            fn () => app(SimpanPeran::class)->handle($pelaku, null, 'Peran Baru', []),
            fn () => app(SimpanPeran::class)->handle($pelaku, $guru, 'Guru', ['kas.catat']),
            fn () => app(HapusPeran::class)->handle($pelaku, $guru),
        ];

        foreach ($percobaan as $i => $coba) {
            try {
                $coba();
                $this->fail("Percobaan {$i} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertFalse($pelaku->can('viewAny', Peran::class));
        $this->assertDatabaseMissing('peran_izin', ['peran_id' => $guru->id, 'izin' => 'kas.catat']);
    }

    public function test_akun_operator_yang_diberi_semua_izin_tetap_tidak_dapat_mengatur_peran(): void
    {
        $admin = $this->admin();
        $operator = Peran::bawaan(PeranBawaan::Operator);
        app(SimpanPeran::class)->handle($admin, $operator, 'Operator', array_column(Izin::cases(), 'value'));
        $pelaku = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->assertFalse($pelaku->can('create', Peran::class));
        $this->assertFalse($pelaku->can('berikan', Peran::class));
    }
}
