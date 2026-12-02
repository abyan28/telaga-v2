<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\PasangPeranBawaan;
use App\Actions\Sistem\SimpanPeran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PeranBawaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_enam_peran_bawaan_terpasang_dengan_tanda_dikunci(): void
    {
        $this->assertSame(6, Peran::count());

        $harapan = [
            'admin' => ['Admin', true],
            'operator' => ['Operator', false],
            'kepala_ra' => ['Kepala RA', false],
            'bendahara' => ['Bendahara', false],
            'guru' => ['Guru', false],
            'wali' => ['Wali', true],
        ];

        foreach ($harapan as $kode => [$nama, $dikunci]) {
            $peran = Peran::bawaan(PeranBawaan::from($kode));
            $this->assertSame($nama, $peran->nama);
            $this->assertSame($dikunci, $peran->dikunci);
        }
    }

    public function test_peran_yang_dikunci_tidak_punya_baris_izin(): void
    {
        foreach ([PeranBawaan::Admin, PeranBawaan::Wali] as $kode) {
            $this->assertSame(0, Peran::bawaan($kode)->barisIzin()->count());
        }
    }

    public function test_dijalankan_ulang_tidak_membuat_data_ganda_dan_tidak_menimpa_izin_admin(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $operator = Peran::bawaan(PeranBawaan::Operator);
        app(SimpanPeran::class)->handle($admin, $operator, 'Operator', ['situs.kelola']);
        $jumlahBaris = DB::table('peran_izin')->count();

        app(PasangPeranBawaan::class)->handle();

        $this->assertSame(6, Peran::count());
        $this->assertSame($jumlahBaris, DB::table('peran_izin')->count());
        $this->assertSame(['situs.kelola'], $operator->barisIzin()->pluck('izin')->all());
    }

    public function test_kode_izin_usang_dibersihkan_dan_diabaikan_saat_dibaca(): void
    {
        $guru = Peran::bawaan(PeranBawaan::Guru);
        DB::table('peran_izin')->insert(['peran_id' => $guru->id, 'izin' => 'izin.lama']);
        $akun = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        $this->assertTrue($akun->can('absensi.catat_kelas'));

        app(PasangPeranBawaan::class)->handle();

        $this->assertDatabaseMissing('peran_izin', ['izin' => 'izin.lama']);
    }

    public function test_peran_bawaan_yang_dihapus_dipasang_kembali(): void
    {
        Peran::bawaan(PeranBawaan::Guru)->delete();

        app(PasangPeranBawaan::class)->handle();

        $this->assertTrue(Peran::bawaan(PeranBawaan::Guru)->barisIzin()->exists());
    }
}
