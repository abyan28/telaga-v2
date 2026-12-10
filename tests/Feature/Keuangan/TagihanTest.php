<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BatalkanTagihan;
use App\Actions\Keuangan\BeriKeringanan;
use App\Actions\Keuangan\BuatTagihan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Peran;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Tagihan satuan, pembatalan, keringanan, status, dan tunggakan (alur 6, spec 3.1).
 */
class TagihanTest extends TestCase
{
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Akun $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');
        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
    }

    public function test_spp_satuan_mendapat_nama_bulan_dan_jatuh_tempo_akhir_bulan(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);

        $tagihan = app(BuatTagihan::class)->handle($this->bendahara, [
            'murid_id' => $murid->id,
            'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::Spp)->id,
            'bulan' => '2027-02',
            'nominal' => 160000,
            'nama' => 'diabaikan',
        ]);

        $this->assertSame('SPP Februari 2027', $tagihan->nama);
        $this->assertSame('2027-02-01', $tagihan->bulan?->toDateString());
        $this->assertSame('2027-02-28', $tagihan->jatuh_tempo->toDateString());
        $this->assertSame(StatusTagihan::BelumDibayar, $this->statusTagihan($tagihan));
        $this->assertSame(0, $tagihan->fresh()->terbayar);
        $this->assertSame($this->bendahara->id, $tagihan->dibuat_oleh_id);
        $this->assertNull($tagihan->penagihan_id);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::Tambah->value)->where('subjek_tipe', 'tagihan')->exists());
    }

    public function test_spp_ganda_di_bulan_yang_sama_ditolak_termasuk_yang_dibatalkan(): void
    {
        $murid = $this->buatMurid();
        $this->buatTagihanUji($murid, KodeJenisTagihan::Spp, ['nama' => 'SPP Februari 2027', 'bulan' => '2027-02-01', 'status' => StatusTagihan::Dibatalkan]);

        $this->assertDitolak(fn () => app(BuatTagihan::class)->handle($this->bendahara, [
            'murid_id' => $murid->id,
            'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::Spp)->id,
            'bulan' => '2027-02-15',
            'nominal' => 160000,
        ]), 'bulan');
    }

    public function test_jenis_sekali_wajib_nama_dan_jatuh_tempo(): void
    {
        $murid = $this->buatMurid();
        $isian = ['murid_id' => $murid->id, 'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::BiayaKegiatan)->id, 'nominal' => 75000];

        $this->assertDitolak(fn () => app(BuatTagihan::class)->handle($this->bendahara, $isian), 'jatuh_tempo');

        $tagihan = app(BuatTagihan::class)->handle($this->bendahara, [...$isian, 'nama' => 'Manasik Haji', 'jatuh_tempo' => '2027-04-15', 'keterangan' => 'Kegiatan April']);
        $this->assertSame('Manasik Haji', $tagihan->nama);
        $this->assertNull($tagihan->bulan);
        $this->assertSame('2027-04-15', $tagihan->jatuh_tempo->toDateString());
        $this->assertSame('Kegiatan April', $tagihan->keterangan);
    }

    public function test_murid_tidak_aktif_jenis_ppdb_jenis_nonaktif_dan_nominal_nol_ditolak(): void
    {
        $aktif = $this->buatMurid();
        $pindah = $this->buatMurid(['status' => StatusMurid::Pindah, 'tanggal_keluar' => '2027-02-01']);
        $nonaktif = JenisTagihan::query()->create(['nama' => 'Lama', 'sifat' => 'sekali', 'boleh_dicicil' => false, 'aktif' => false]);
        $isian = ['murid_id' => $aktif->id, 'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::BiayaKegiatan)->id, 'nama' => 'Outbound', 'nominal' => 50000, 'jatuh_tempo' => '2027-04-01'];

        $this->assertDitolak(fn () => app(BuatTagihan::class)->handle($this->bendahara, [...$isian, 'murid_id' => $pindah->id]), 'murid_id');
        $this->assertDitolak(fn () => app(BuatTagihan::class)->handle($this->bendahara, [...$isian, 'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::UangPangkal)->id]), 'jenis_tagihan_id');
        $this->assertDitolak(fn () => app(BuatTagihan::class)->handle($this->bendahara, [...$isian, 'jenis_tagihan_id' => $nonaktif->id]), 'jenis_tagihan_id');
        $this->assertDitolak(fn () => app(BuatTagihan::class)->handle($this->bendahara, [...$isian, 'nominal' => 0]), 'nominal');
        $this->assertSame(0, Tagihan::query()->count());
    }

    public function test_pembatalan_wajib_alasan_dan_mengisi_kolom_pembatalan(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid(['nama_lengkap' => 'Bima']));

        $this->assertDitolak(fn () => app(BatalkanTagihan::class)->handle($this->bendahara, $tagihan, ' '), 'alasan');

        app(BatalkanTagihan::class)->handle($this->bendahara, $tagihan, 'Salah murid');

        $tagihan->refresh();
        $this->assertSame(StatusTagihan::Dibatalkan, $tagihan->status);
        $this->assertSame('Salah murid', $tagihan->alasan_batal);
        $this->assertSame($this->bendahara->id, $tagihan->dibatalkan_oleh_id);
        $this->assertSame('2027-03-10 09:00:00', $tagihan->dibatalkan_pada?->toDateTimeString());
        $this->assertSame(0, $tagihan->sisa());

        $log = LogAktivitas::query()->where('aksi', AksiLog::TagihanBatal->value)->firstOrFail();
        $this->assertSame(['status' => 'belum_dibayar'], $log->nilai_lama);
        $this->assertStringContainsString('Bima', $log->keterangan);

        $this->assertDitolak(fn () => app(BatalkanTagihan::class)->handle($this->bendahara, $tagihan, 'Lagi'), 'alasan');
    }

    public function test_tagihan_berpembayaran_tidak_dapat_dibatalkan(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid(), KodeJenisTagihan::UangPangkal, ['nominal' => 100_000]);
        $this->bayarUji($tagihan, 20_000);

        $this->assertDitolak(fn () => app(BatalkanTagihan::class)->handle($this->bendahara, $tagihan, 'Salah'), 'alasan');
        $this->assertSame(StatusTagihan::Sebagian, $this->statusTagihan($tagihan));
    }

    public function test_keringanan_menurunkan_nominal_dan_mencatat_nilai_lama_baru_serta_alasan(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid(['nama_lengkap' => 'Citra']), KodeJenisTagihan::Spp, ['nama' => 'SPP Maret 2027', 'bulan' => '2027-03-01', 'nominal' => 160_000]);

        app(BeriKeringanan::class)->handle($this->bendahara, $tagihan, '100000', 'Diputuskan Kepala RA');

        $this->assertSame(100_000, $tagihan->fresh()->nominal);
        $log = LogAktivitas::query()->where('aksi', AksiLog::TagihanKeringanan->value)->firstOrFail();
        $this->assertSame(['nominal' => 160000], $log->nilai_lama);
        $this->assertSame(['nominal' => 100000, 'status' => 'belum_dibayar'], $log->nilai_baru);
        $this->assertSame(['alasan' => 'Diputuskan Kepala RA'], $log->data_tambahan);
        $this->assertStringContainsString('dari Rp160.000 menjadi Rp100.000', $log->keterangan);
    }

    public function test_keringanan_naik_sama_nol_atau_tanpa_alasan_ditolak(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid(), KodeJenisTagihan::BiayaKegiatan, ['nominal' => 50_000]);

        $this->assertDitolak(fn () => app(BeriKeringanan::class)->handle($this->bendahara, $tagihan, 60000, 'Naik'), 'nominal');
        $this->assertDitolak(fn () => app(BeriKeringanan::class)->handle($this->bendahara, $tagihan, 50000, 'Sama'), 'nominal');
        $this->assertDitolak(fn () => app(BeriKeringanan::class)->handle($this->bendahara, $tagihan, 0, 'Nol'), 'nominal');
        $this->assertDitolak(fn () => app(BeriKeringanan::class)->handle($this->bendahara, $tagihan, 40000, ''), 'alasan');
        $this->assertSame(50_000, $tagihan->fresh()->nominal);
    }

    public function test_keringanan_ditolak_untuk_tagihan_lunas_dibatalkan_dan_di_bawah_yang_sudah_dibayar(): void
    {
        $murid = $this->buatMurid();
        $sebagian = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'A', 'terbayar' => 10_000]);
        $lunas = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'B', 'terbayar' => 50_000]);
        $batal = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'C', 'status' => StatusTagihan::Dibatalkan]);

        foreach ([$sebagian, $lunas, $batal] as $tagihan) {
            $this->assertDitolak(fn () => app(BeriKeringanan::class)->handle($this->bendahara, $tagihan, 5000, 'Coba'), 'nominal');
        }
    }

    public function test_status_dihitung_dari_terbayar_dan_dibatalkan_tidak_berubah(): void
    {
        $tagihan = new Tagihan(['nominal' => 100, 'terbayar' => 0]);
        $tagihan->perbaruiStatus();
        $this->assertSame(StatusTagihan::BelumDibayar, $tagihan->status);

        $tagihan->terbayar = 40;
        $tagihan->perbaruiStatus();
        $this->assertSame(StatusTagihan::Sebagian, $tagihan->status);
        $this->assertSame(60, $tagihan->sisa());

        $tagihan->terbayar = 100;
        $tagihan->perbaruiStatus();
        $this->assertSame(StatusTagihan::Lunas, $tagihan->status);

        $tagihan->status = StatusTagihan::Dibatalkan;
        $tagihan->terbayar = 0;
        $tagihan->perbaruiStatus();
        $this->assertSame(StatusTagihan::Dibatalkan, $tagihan->status);
    }

    public function test_tunggakan_adalah_tagihan_belum_lunas_yang_jatuh_temponya_sudah_lewat(): void
    {
        $murid = $this->buatMurid();
        $lewat = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Lewat', 'jatuh_tempo' => '2027-03-09']);
        $hariIni = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Hari ini', 'jatuh_tempo' => '2027-03-10']);
        $sebagian = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Sebagian', 'jatuh_tempo' => '2027-01-31', 'terbayar' => 10_000]);
        $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Lunas', 'jatuh_tempo' => '2027-01-31', 'terbayar' => 50_000]);
        $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Batal', 'jatuh_tempo' => '2027-01-31', 'status' => StatusTagihan::Dibatalkan]);

        $this->assertEqualsCanonicalizing([$lewat->id, $sebagian->id], Tagihan::query()->tunggakan()->pluck('id')->all());
        $this->assertNotContains($hariIni->id, Tagihan::query()->tunggakan()->pluck('id')->all());
    }

    public function test_database_menolak_terbayar_melebihi_nominal(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid());

        $this->expectException(QueryException::class);
        DB::table('tagihan')->where('id', $tagihan->id)->update(['terbayar' => 60_000]);
    }

    public function test_kepala_ra_operator_dan_guru_tidak_dapat_membuat_atau_membatalkan_dan_guru_tidak_dapat_memberi_keringanan(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid());
        $isian = ['murid_id' => $tagihan->murid_id, 'jenis_tagihan_id' => $tagihan->jenis_tagihan_id, 'nama' => 'X', 'nominal' => 1000, 'jatuh_tempo' => '2027-04-01'];

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Operator, PeranBawaan::Guru] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            foreach ([
                fn () => app(BuatTagihan::class)->handle($akun, $isian),
                fn () => app(BatalkanTagihan::class)->handle($akun, $tagihan, 'x'),
                ...($peran === PeranBawaan::Guru ? [fn () => app(BeriKeringanan::class)->handle($akun, $tagihan, 1000, 'x')] : []),
            ] as $kerja) {
                try {
                    $kerja();
                    $this->fail("{$peran->nama()} seharusnya ditolak.");
                } catch (AuthorizationException) {
                    // Ditolak sesuai izin.
                }
            }
        }

        $this->assertSame(1, Tagihan::query()->count());
        $this->assertSame(StatusTagihan::BelumDibayar, $this->statusTagihan($tagihan));
    }

    public function test_peran_yang_hanya_memegang_tagihan_kelola_tidak_dapat_memberi_keringanan(): void
    {
        $peran = Peran::query()->create(['nama' => 'Staf tagihan', 'dikunci' => false]);
        DB::table('peran_izin')->insert(['peran_id' => $peran->id, 'izin' => 'tagihan.kelola']);
        $akun = Akun::factory()->create();
        $akun->peran()->attach($peran->id);
        $tagihan = $this->buatTagihanUji($this->buatMurid());

        $this->expectException(AuthorizationException::class);
        app(BeriKeringanan::class)->handle($akun, $tagihan, 1000, 'x');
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
