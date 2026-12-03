<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Batas data murid: izin semua kelas, izin lingkup kelas, dan penolakan bagi peran lain (spec 2.2).
 */
class MuridBatasDataTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Kelas $kelasA;

    private Kelas $kelasB;

    private Murid $muridA;

    private Murid $muridB;

    private Murid $tanpaKelas;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-03 10:00:00');

        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->kelasA = $this->buatKelas($tahun, 'A1');
        $this->kelasB = $this->buatKelas($tahun, 'A2');
        $this->muridA = $this->buatMurid(['nama_lengkap' => 'Murid Kelas A']);
        $this->muridB = $this->buatMurid(['nama_lengkap' => 'Murid Kelas B']);
        $this->tanpaKelas = $this->buatMurid(['nama_lengkap' => 'Murid Tanpa Kelas']);
        $this->tempatkan($this->muridA, $this->kelasA, '2026-07-12');
        $this->tempatkan($this->muridB, $this->kelasB, '2026-07-12');
    }

    /**
     * @return list<string>
     */
    private function namaYangTerlihat(Akun $akun): array
    {
        return Murid::query()->dapatDilihatOleh($akun)->orderBy('nama_lengkap')->pluck('nama_lengkap')->all();
    }

    public function test_pemegang_izin_semua_murid_melihat_semuanya(): void
    {
        foreach ([PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Admin] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            $this->assertCount(3, $this->namaYangTerlihat($akun), $peran->value);
            $this->assertTrue($akun->can('view', $this->muridB), $peran->value);
            $this->assertTrue($akun->can('viewAny', Murid::class), $peran->value);
        }
    }

    public function test_guru_hanya_melihat_murid_kelas_yang_diampunya(): void
    {
        $guru = $this->buatGuru();
        $this->buatPenugasan($this->kelasA, $guru, JenisPenugasan::GuruPendamping, '2026-07-12');

        $this->assertSame(['Murid Kelas A'], $this->namaYangTerlihat($guru));
        $this->assertTrue($guru->can('view', $this->muridA));
        $this->assertFalse($guru->can('view', $this->muridB));
        $this->assertFalse($guru->can('view', $this->tanpaKelas));
        $this->assertTrue($guru->can('viewAny', Murid::class));
    }

    public function test_guru_masih_melihat_murid_kelas_setelah_penugasan_selesai(): void
    {
        $guru = $this->buatGuru();
        $this->buatPenugasan($this->kelasA, $guru, JenisPenugasan::WaliKelas, '2026-07-12', '2026-09-30');

        $this->assertSame(['Murid Kelas A'], $this->namaYangTerlihat($guru));
    }

    public function test_guru_tanpa_penugasan_tidak_melihat_murid_apa_pun(): void
    {
        $this->assertSame([], $this->namaYangTerlihat($this->buatGuru()));
    }

    public function test_guru_yang_juga_operator_melihat_semua_murid(): void
    {
        $guru = $this->buatGuru();
        $this->buatPenugasan($this->kelasA, $guru, JenisPenugasan::WaliKelas, '2026-07-12');
        $guru->peran()->attach(Akun::factory()->berperan(PeranBawaan::Operator)->create()->peran->first()->id);
        $guru->lupakanIzin();

        $this->assertCount(3, $this->namaYangTerlihat($guru));
    }

    public function test_wali_dan_peran_tanpa_izin_tidak_melihat_murid(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        $this->assertSame([], $this->namaYangTerlihat($wali));
        $this->assertFalse($wali->can('viewAny', Murid::class));
        $this->assertFalse($wali->can('view', $this->muridA));
    }

    public function test_hanya_pemegang_izin_ubah_boleh_menambah_dan_mengubah(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->assertTrue($operator->can('create', Murid::class));
        $this->assertTrue($operator->can('update', $this->muridA));

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            $this->assertFalse($akun->can('create', Murid::class), $peran->value);
            $this->assertFalse($akun->can('update', $this->muridA), $peran->value);
        }
    }

    public function test_murid_tidak_dapat_dihapus_oleh_siapa_pun(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $this->assertFalse($admin->can('delete', $this->muridA));
    }
}
