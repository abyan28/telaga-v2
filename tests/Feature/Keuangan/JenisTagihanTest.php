<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\AturAktifJenisTagihan;
use App\Actions\Keuangan\HapusJenisTagihan;
use App\Actions\Keuangan\SimpanJenisTagihan;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\SifatTagihan;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Database\Seeders\JenisTagihanBawaanSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Jenis tagihan (alur 6, spec 3.1): jenis bawaan, jenis baru buatan Bendahara, aktif/nonaktif, dan hapus.
 */
class JenisTagihanTest extends TestCase
{
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Akun $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
    }

    public function test_tujuh_jenis_bawaan_terpasang_sekali_dan_nominal_yang_diubah_tidak_ditimpa(): void
    {
        $spp = $this->jenis(KodeJenisTagihan::Spp);
        $this->assertSame(160_000, $spp->nominal_bawaan);
        $this->assertSame(SifatTagihan::Bulanan, $spp->sifat);
        $this->assertFalse($spp->boleh_dicicil);
        $this->assertTrue($this->jenis(KodeJenisTagihan::UangPangkal)->boleh_dicicil);
        $this->assertNull($this->jenis(KodeJenisTagihan::BiayaKegiatan)->nominal_bawaan);

        $spp->update(['nominal_bawaan' => 175_000]);
        $this->seed(JenisTagihanBawaanSeeder::class);

        $this->assertSame(7, JenisTagihan::query()->count());
        $this->assertSame(175_000, $spp->fresh()->nominal_bawaan);
    }

    public function test_jenis_baru_selalu_tidak_boleh_dicicil_dan_tercatat_di_log(): void
    {
        $jenis = app(SimpanJenisTagihan::class)->handle($this->bendahara, ['nama' => ' Buku Paket ', 'sifat' => 'sekali', 'nominal_bawaan' => 120000, 'boleh_dicicil' => true]);

        $this->assertSame('Buku Paket', $jenis->nama);
        $this->assertFalse($jenis->boleh_dicicil);
        $this->assertTrue($jenis->aktif);
        $this->assertNull($jenis->kode);
        $this->assertTrue(LogAktivitas::query()->where('aksi', 'tambah')->where('subjek_tipe', 'jenis_tagihan')->exists());
    }

    public function test_nama_ganda_dan_nominal_nol_ditolak(): void
    {
        $this->assertDitolak(fn () => app(SimpanJenisTagihan::class)->handle($this->bendahara, ['nama' => 'SPP', 'sifat' => 'sekali']), 'nama');
        $this->assertDitolak(fn () => app(SimpanJenisTagihan::class)->handle($this->bendahara, ['nama' => 'Buku', 'nominal_bawaan' => 0]), 'nominal_bawaan');
    }

    public function test_jenis_bawaan_hanya_dapat_diubah_nama_dan_nominalnya(): void
    {
        $spp = $this->jenis(KodeJenisTagihan::Spp);

        app(SimpanJenisTagihan::class)->handle($this->bendahara, ['nama' => 'SPP Bulanan', 'sifat' => 'bulanan', 'nominal_bawaan' => 170000], $spp);
        $this->assertSame('SPP Bulanan', $spp->fresh()->nama);
        $this->assertSame(170_000, $spp->fresh()->nominal_bawaan);
        $log = LogAktivitas::query()->where('aksi', 'ubah')->latest('id')->firstOrFail();
        $this->assertSame(['nama' => 'SPP', 'nominal_bawaan' => 160000], $log->nilai_lama);

        $this->assertDitolak(fn () => app(SimpanJenisTagihan::class)->handle($this->bendahara, ['nama' => 'SPP Bulanan', 'sifat' => 'sekali'], $spp), 'sifat');
    }

    public function test_jenis_bawaan_tidak_dapat_dinonaktifkan_atau_dihapus(): void
    {
        $spp = $this->jenis(KodeJenisTagihan::Spp);

        $this->assertDitolak(fn () => app(AturAktifJenisTagihan::class)->handle($this->bendahara, $spp, false), 'aktif');
        $this->assertDitolak(fn () => app(HapusJenisTagihan::class)->handle($this->bendahara, $spp), 'jenis');
        $this->assertTrue($spp->fresh()->aktif);
    }

    public function test_jenis_bertagihan_tidak_dapat_dihapus_atau_diubah_sifatnya_tetapi_dapat_dinonaktifkan(): void
    {
        $jenis = JenisTagihan::query()->create(['nama' => 'Buku', 'sifat' => SifatTagihan::Sekali, 'boleh_dicicil' => false]);
        $this->buatTagihanUji($this->buatMurid(), KodeJenisTagihan::BiayaKegiatan, ['jenis_tagihan_id' => $jenis->id]);

        $this->assertDitolak(fn () => app(HapusJenisTagihan::class)->handle($this->bendahara, $jenis), 'jenis');
        $this->assertDitolak(fn () => app(SimpanJenisTagihan::class)->handle($this->bendahara, ['nama' => 'Buku', 'sifat' => 'bulanan'], $jenis), 'sifat');

        app(AturAktifJenisTagihan::class)->handle($this->bendahara, $jenis, false);
        $this->assertFalse($jenis->fresh()->aktif);
        $this->assertFalse(JenisTagihan::query()->dapatDitagih()->whereKey($jenis->id)->exists());

        app(AturAktifJenisTagihan::class)->handle($this->bendahara, $jenis, true);
        $this->assertTrue($jenis->fresh()->aktif);
    }

    public function test_jenis_yang_belum_dipakai_dapat_dihapus_dan_tercatat(): void
    {
        $jenis = JenisTagihan::query()->create(['nama' => 'Buku', 'sifat' => SifatTagihan::Sekali, 'boleh_dicicil' => false]);

        app(HapusJenisTagihan::class)->handle($this->bendahara, $jenis);

        $this->assertModelMissing($jenis);
        $this->assertTrue(LogAktivitas::query()->where('aksi', 'hapus')->where('subjek_tipe', 'jenis_tagihan')->exists());
    }

    public function test_jenis_ppdb_tidak_dapat_ditagih_dari_halaman_tagihan(): void
    {
        $dapat = JenisTagihan::query()->dapatDitagih()->get()->map(fn (JenisTagihan $j): ?string => $j->kode?->value)->all();

        $this->assertEqualsCanonicalizing(['daftar_ulang', 'spp', 'biaya_kegiatan'], $dapat);
    }

    public function test_hanya_pemegang_tagihan_kelola_yang_mengelola_jenis(): void
    {
        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Operator, PeranBawaan::Guru] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            try {
                app(SimpanJenisTagihan::class)->handle($akun, ['nama' => 'Buku '.$peran->value]);
                $this->fail("{$peran->nama()} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->assertDatabaseMissing('jenis_tagihan', ['nama' => 'Buku '.$peran->value]);
            }
        }
    }

    /**
     * Pekerjaan harus ditolak dengan pesan pada isian tertentu.
     */
    private function assertDitolak(callable $kerja, string $isian): void
    {
        try {
            $kerja();
            $this->fail("Seharusnya ditolak pada isian {$isian}.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($isian, $e->errors());
        }
    }
}
