<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Batas data: izin lingkup kelas dan izin semua kelas (alur 1).
 */
class LingkupIzinTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_hanya_mendapat_lingkup_kelas(): void
    {
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        $this->assertSame(LingkupData::Kelas, $guru->lingkupIzin(Izin::MuridLihatKelas));
        $this->assertSame(LingkupData::Kelas, $guru->lingkupIzin(Izin::AbsensiCatatKelas));
    }

    public function test_operator_mendapat_semua_kelas(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->assertSame(LingkupData::Semua, $operator->lingkupIzin(Izin::MuridLihatKelas));
        $this->assertSame(LingkupData::Semua, $operator->lingkupIzin(Izin::AbsensiCatatKelas));
        $this->assertSame(LingkupData::Semua, $operator->lingkupIzin(Izin::MuridLihat));
    }

    public function test_guru_yang_juga_operator_mendapat_semua_kelas(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Operator)->create();

        $this->assertSame(LingkupData::Semua, $akun->lingkupIzin(Izin::AbsensiProsesIzinKelas));
        $this->assertSame(LingkupData::Semua, $akun->lingkupIzin(Izin::PengumumanKirimKelas));
        // Tabungan kelas tidak punya pasangan di Operator, jadi tetap lingkup kelas.
        $this->assertSame(LingkupData::Kelas, $akun->lingkupIzin(Izin::TabunganLihatKelas));
    }

    public function test_akun_tanpa_izin_tidak_mendapat_lingkup(): void
    {
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        $this->assertNull($bendahara->lingkupIzin(Izin::AbsensiCatatKelas));
        $this->assertNull($wali->lingkupIzin(Izin::MuridLihatKelas));
    }

    public function test_bendahara_melihat_tabungan_semua_kelas(): void
    {
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();

        $this->assertSame(LingkupData::Semua, $bendahara->lingkupIzin(Izin::TabunganLihatKelas));
    }

    public function test_tanda_khusus_wali_kelas(): void
    {
        $khusus = array_filter(Izin::cases(), fn (Izin $izin) => $izin->khususWaliKelas());

        $this->assertEqualsCanonicalizing(
            [Izin::MuridUbahKelas, Izin::TabunganLihatKelas, Izin::TabunganSetorKelas, Izin::AbsensiProsesIzinKelas, Izin::PengumumanKirimKelas],
            array_values($khusus),
        );

        foreach ($khusus as $izin) {
            $this->assertTrue($izin->lingkupKelas(), $izin->value);
        }

        $this->assertFalse(Izin::AbsensiCatatKelas->khususWaliKelas());
    }

    public function test_pasangan_semua_kelas_bukan_izin_lingkup_kelas(): void
    {
        foreach (Izin::cases() as $izin) {
            if ($izin->izinSemuaKelas() !== null) {
                $this->assertTrue($izin->lingkupKelas(), $izin->value);
                $this->assertFalse($izin->izinSemuaKelas()->lingkupKelas(), $izin->value);
            }
        }
    }
}
