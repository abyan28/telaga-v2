<?php

namespace Tests\Feature\Wali;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Batas data wali (spec 2.4, alur 1): wali hanya melihat anak yang tertaut ke akunnya, tanpa hak mengubah.
 */
class BatasDataWaliTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    /**
     * Id murid yang boleh dilihat akun.
     *
     * @return list<int>
     */
    private function terlihat(Akun $akun): array
    {
        return Murid::query()->dapatDilihatOleh($akun)->orderBy('id')->pluck('id')->all();
    }

    public function test_wali_hanya_melihat_anaknya_sendiri(): void
    {
        $anak = $this->buatMurid();
        $anakLain = $this->buatMurid();
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($anak->id);

        $this->assertSame([$anak->id], $this->terlihat($wali));
        $this->assertTrue($wali->can('view', $anak));
        $this->assertFalse($wali->can('view', $anakLain));
    }

    public function test_wali_tidak_dapat_mengubah_atau_menambah_murid(): void
    {
        $anak = $this->buatMurid();
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($anak->id);

        $this->assertFalse($wali->can('update', $anak));
        $this->assertFalse($wali->can('create', Murid::class));
        $this->assertFalse($wali->can('viewAny', Murid::class));
    }

    public function test_calon_wali_tanpa_anak_dan_akun_tanpa_peran_tidak_melihat_murid(): void
    {
        $this->buatMurid();
        $calon = Akun::factory()->create();
        $waliTanpaAnak = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        $this->assertSame([], $this->terlihat($calon));
        $this->assertSame([], $this->terlihat($waliTanpaAnak));
    }

    public function test_wali_yang_semua_anaknya_sudah_keluar_tetap_melihat_anaknya(): void
    {
        $lulus = Murid::factory()->sudahKeluar(StatusMurid::Lulus)->create();
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($lulus->id);

        $this->assertSame([$lulus->id], $this->terlihat($wali));
    }

    public function test_satu_wali_dua_anak_dan_wali_lain_hanya_anaknya(): void
    {
        $a = $this->buatMurid();
        $b = $this->buatMurid();
        $c = $this->buatMurid();
        $ayah = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $ibu = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $ayah->anak()->attach([$a->id, $b->id]);
        $ibu->anak()->attach($c->id);

        $this->assertSame([$a->id, $b->id], $this->terlihat($ayah));
        $this->assertSame([$c->id], $this->terlihat($ibu));
    }

    public function test_guru_yang_juga_wali_melihat_gabungan_anaknya_dan_murid_kelasnya(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun, 'A1');
        $muridKelas = $this->buatMurid();
        $anakSendiri = $this->buatMurid();
        $lain = $this->buatMurid();
        $this->tempatkan($muridKelas, $kelas, '2026-07-12');
        $guru = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create();
        $this->buatPenugasan($kelas, $guru, JenisPenugasan::WaliKelas, '2026-07-12');
        $guru->anak()->attach($anakSendiri->id);

        $this->assertEqualsCanonicalizing([$muridKelas->id, $anakSendiri->id], $this->terlihat($guru));
        $this->assertNotContains($lain->id, $this->terlihat($guru));
    }

    public function test_staf_dengan_izin_semua_murid_tetap_melihat_semuanya(): void
    {
        $a = $this->buatMurid();
        $b = $this->buatMurid();

        $this->assertSame([$a->id, $b->id], $this->terlihat(Akun::factory()->berperan(PeranBawaan::Operator)->create()));
    }

    public function test_tautan_tidak_dapat_dihapus_bersama_murid_atau_akun_karena_relasi_restrict(): void
    {
        $anak = $this->buatMurid();
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($anak->id);

        $this->expectException(QueryException::class);
        $anak->delete();
    }
}
