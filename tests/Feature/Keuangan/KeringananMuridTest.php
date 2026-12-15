<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\AjukanKeringananMurid;
use App\Actions\Keuangan\BeriKeringanan;
use App\Actions\Keuangan\BuatSppBulanan;
use App\Actions\Keuangan\CabutKeringananMurid;
use App\Actions\Keuangan\PutuskanKeringananMurid;
use App\Actions\Keuangan\RingankanTunggakan;
use App\Actions\Keuangan\TerapkanKeringananMurid;
use App\Actions\Ppdb\BuatSppSusulan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusKeringanan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Keuangan\KeringananTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Keuangan\KeringananDiputuskan;
use App\Notifications\Keuangan\KeringananMenunggu;
use App\Support\Keuangan\HitungKeringanan;
use App\Support\Keuangan\RekapKeringanan;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Keringanan per murid, keringanan satu tagihan Sebagian, Ringankan Tunggakan, portal, dan Rekap Keringanan (spec 11.14).
 */
class KeringananMuridTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private Akun $operator;

    private Akun $kepala;

    private Akun $guru;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');
        Notification::fake();

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
        $this->guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
    }

    /**
     * Mengajukan keringanan. Bawaannya SPP 50% kategori yatim mulai Maret 2027 tanpa batas akhir.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function ajukan(Akun $pelaku, Murid $murid, array $ubah = []): KeringananMurid
    {
        return app(AjukanKeringananMurid::class)->handle($pelaku, $murid, array_merge([
            'sasaran' => 'spp',
            'persen' => 50,
            'kategori' => 'yatim',
            'keterangan' => 'Ayah wafat tahun 2026.',
            'berlaku_mulai' => '2027-03',
            'berlaku_sampai' => null,
        ], $ubah));
    }

    /**
     * Tagihan SPP satu bulan milik murid.
     */
    private function spp(Murid $murid, string $bulan): Tagihan
    {
        return Tagihan::query()->where('murid_id', $murid->id)->whereDate('bulan', "{$bulan}-01")->sole();
    }

    /**
     * Memastikan kerja ditolak dengan galat validasi pada kunci tertentu.
     */
    private function assertDitolak(callable $kerja, string $kunci): void
    {
        try {
            $kerja();
            $this->fail("Seharusnya ditolak pada {$kunci}.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());
        }
    }

    /**
     * Memastikan kerja ditolak karena izin.
     */
    private function assertTanpaIzin(callable $kerja): void
    {
        try {
            $kerja();
            $this->fail('Seharusnya ditolak karena izin.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_hitungan_persen_dibulatkan_ke_bawah_dan_sisa_kelompok_masuk_uang_pangkal(): void
    {
        $this->assertSame(80_000, HitungKeringanan::potongan(160_000, 50));
        $this->assertSame(51_333, HitungKeringanan::potongan(155_555, 33));
        $this->assertSame(['baju' => 2, 'pangkal' => 3, 'mutu' => 2], HitungKeringanan::potonganKelompok(['baju' => 5, 'pangkal' => 5, 'mutu' => 5], 50, 'pangkal'));
        $this->assertSame(['nominal' => 160_000], HitungKeringanan::kolomTagihan(160_000, null));
    }

    public function test_spp_bulanan_dipotong_hanya_untuk_keringanan_yang_berlaku_dan_tidak_ganda(): void
    {
        $citra = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $dodi = $this->buatMurid(['nama_lengkap' => 'Dodi']);
        $eko = $this->buatMurid(['nama_lengkap' => 'Eko']);
        $berlaku = $this->ajukan($this->kepala, $citra);
        $this->ajukan($this->bendahara, $dodi);

        app(BuatSppBulanan::class)->handle(null, '2027-02');
        app(BuatSppBulanan::class)->handle(null, '2027-03');

        $this->assertSame(160_000, $this->spp($citra, '2027-02')->nominal, 'Sebelum masa berlaku tetap penuh.');
        $maret = $this->spp($citra, '2027-03');
        $this->assertSame(80_000, $maret->nominal);
        $this->assertSame(160_000, $maret->nominal_penuh);
        $this->assertSame(80_000, $maret->potongan_keringanan);
        $this->assertSame($berlaku->id, $maret->keringanan_murid_id);
        $this->assertSame(160_000, $this->spp($dodi, '2027-03')->nominal, 'Pengajuan yang belum disetujui tidak memotong.');
        $this->assertSame(160_000, $this->spp($eko, '2027-03')->nominal);

        $this->assertSame(0, app(BuatSppBulanan::class)->handle(null, '2027-03'));
        $this->assertSame(1, Tagihan::query()->where('murid_id', $citra->id)->whereDate('bulan', '2027-03-01')->count());
    }

    public function test_spp_susulan_ikut_dipotong_mulai_bulan_berlaku(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->buatMurid();
        app(BuatSppBulanan::class)->handle(null, '2027-02');
        app(BuatSppBulanan::class)->handle(null, '2027-03');

        $citra = Murid::factory()->calon()->create(['nama_lengkap' => 'Citra']);
        $this->ajukan($this->kepala, $citra);
        $citra->update(['status' => StatusMurid::Aktif, 'tanggal_aktif' => '2027-03-01']);

        app(BuatSppSusulan::class)->handle($citra, $tahun, Carbon::parse('2027-03-01'), null);

        $this->assertSame(160_000, $this->spp($citra, '2027-02')->nominal);
        $this->assertSame(80_000, $this->spp($citra, '2027-03')->nominal);
    }

    public function test_persetujuan_menyesuaikan_tagihan_terbit_dan_melewati_yang_tidak_boleh_diubah(): void
    {
        $citra = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $spp = fn (string $bulan, array $ubah = []): Tagihan => $this->buatTagihanUji($citra, KodeJenisTagihan::Spp, array_merge([
            'nama' => "SPP {$bulan}", 'bulan' => "{$bulan}-01", 'nominal' => 160_000, 'jatuh_tempo' => Carbon::parse("{$bulan}-01")->endOfMonth()->toDateString(),
        ], $ubah));

        $belum = $spp('2027-03');
        $sebagian = $spp('2027-04');
        $this->bayarUji($sebagian, 100_000);
        $lunas = $spp('2027-05');
        $this->bayarUji($lunas, 160_000);
        $batal = $spp('2027-06', ['status' => StatusTagihan::Dibatalkan]);
        $tertahan = $spp('2027-07');
        $this->bayarUji($tertahan, 50_000, ubah: ['status' => StatusPembayaran::MenungguVerifikasi]);
        $sebelumnya = $spp('2027-02');

        $pengajuan = $this->ajukan($this->bendahara, $citra);
        $this->assertSame(StatusKeringanan::Diajukan, $pengajuan->status);
        Notification::assertSentTo($this->kepala, KeringananMenunggu::class);
        $this->assertSame(160_000, $belum->fresh()->nominal, 'Belum berubah sebelum disetujui.');

        $rencana = app(TerapkanKeringananMurid::class)->rencana($pengajuan);
        $this->assertEqualsCanonicalizing([$belum->id, $sebagian->id], array_map(fn (array $r): int => $r['tagihan']->id, $rencana['ubah']));
        $this->assertEqualsCanonicalizing([$lunas->id, $tertahan->id], array_map(fn (array $r): int => $r['tagihan']->id, $rencana['lewati']));

        app(PutuskanKeringananMurid::class)->setujui($this->kepala, $pengajuan);

        $this->assertSame(80_000, $belum->fresh()->nominal);
        $this->assertSame(100_000, $sebagian->fresh()->nominal, 'Tidak di bawah yang sudah dibayar.');
        $this->assertSame(StatusTagihan::Lunas, $sebagian->fresh()->status);
        $this->assertSame(160_000, $lunas->fresh()->nominal);
        $this->assertSame(160_000, $batal->fresh()->nominal);
        $this->assertSame(160_000, $tertahan->fresh()->nominal);
        $this->assertSame(160_000, $sebelumnya->fresh()->nominal, 'Di luar masa berlaku.');
        $this->assertSame(StatusKeringanan::Berlaku, $pengajuan->fresh()->status);
        Notification::assertSentTo($this->bendahara, KeringananDiputuskan::class);
        $this->assertSame(2, LogAktivitas::query()->where('aksi', AksiLog::TagihanKeringanan->value)->count());
    }

    public function test_penggantian_mengakhiri_yang_lama_dan_pencabutan_berlaku_mulai_bulan_berikutnya(): void
    {
        $citra = $this->buatMurid();
        $lama = $this->ajukan($this->kepala, $citra, ['persen' => 25, 'berlaku_mulai' => '2027-01']);
        $baru = $this->ajukan($this->kepala, $citra, ['persen' => 50, 'berlaku_mulai' => '2027-03']);

        $lama->refresh();
        $this->assertSame(StatusKeringanan::Berakhir, $lama->status);
        $this->assertSame('2027-02-01', $lama->berlaku_sampai?->toDateString());
        $this->assertSame(25, HitungKeringanan::sppBerlaku([$citra->id], Carbon::parse('2027-02-01'))[$citra->id]->persen);
        $this->assertSame($baru->id, HitungKeringanan::sppBerlaku([$citra->id], Carbon::parse('2027-03-01'))[$citra->id]->id);

        app(CabutKeringananMurid::class)->ajukan($this->bendahara, $baru, 'Sudah mampu.');
        $this->assertSame(StatusKeringanan::Berlaku, $baru->fresh()->status, 'Pencabutan menunggu persetujuan.');
        app(CabutKeringananMurid::class)->setujui($this->kepala, $baru->fresh());

        $baru->refresh();
        $this->assertSame(StatusKeringanan::Berakhir, $baru->status);
        $this->assertArrayHasKey($citra->id, HitungKeringanan::sppBerlaku([$citra->id], Carbon::parse('2027-03-01')), 'Bulan berjalan tetap terpotong.');
        $this->assertSame([], HitungKeringanan::sppBerlaku([$citra->id], Carbon::parse('2027-04-01')));
    }

    public function test_izin_mengajukan_menyetujui_dan_menarik(): void
    {
        $citra = $this->buatMurid();

        $dariOperator = $this->ajukan($this->operator, $citra);
        $this->assertSame(StatusKeringanan::Diajukan, $dariOperator->status);
        $this->assertTanpaIzin(fn () => app(PutuskanKeringananMurid::class)->setujui($this->operator, $dariOperator));
        $this->assertTanpaIzin(fn () => app(PutuskanKeringananMurid::class)->setujui($this->bendahara, $dariOperator));
        $this->assertTanpaIzin(fn () => app(AjukanKeringananMurid::class)->tarik($this->bendahara, $dariOperator));
        app(AjukanKeringananMurid::class)->tarik($this->operator, $dariOperator);
        $this->assertSame(StatusKeringanan::Ditarik, $dariOperator->fresh()->status);

        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        foreach ([$this->guru, $wali] as $akun) {
            $this->assertTanpaIzin(fn () => $this->ajukan($akun, $citra));
        }

        $dariBendahara = $this->ajukan($this->bendahara, $citra, ['sasaran' => 'biaya_masuk', 'berlaku_mulai' => null]);
        app(PutuskanKeringananMurid::class)->tolak($this->kepala, $dariBendahara, 'Belum ada surat keterangan.');
        $this->assertSame(StatusKeringanan::Ditolak, $dariBendahara->fresh()->status);
        $this->assertDitolak(fn () => app(PutuskanKeringananMurid::class)->tolak($this->kepala, $this->ajukan($this->bendahara, $citra), ''), 'catatan');

        $this->assertTanpaIzin(fn () => app(CabutKeringananMurid::class)->ajukan($this->guru, $this->ajukan($this->kepala, $citra, ['sasaran' => 'biaya_masuk', 'berlaku_mulai' => null]), 'x'));
    }

    public function test_validasi_pengajuan(): void
    {
        $citra = $this->buatMurid();

        $this->assertDitolak(fn () => $this->ajukan($this->bendahara, $citra, ['persen' => 0]), 'persen');
        $this->assertDitolak(fn () => $this->ajukan($this->bendahara, $citra, ['persen' => 100]), 'persen');
        $this->assertDitolak(fn () => $this->ajukan($this->bendahara, $citra, ['keterangan' => '']), 'keterangan');
        $this->assertDitolak(fn () => $this->ajukan($this->bendahara, $citra, ['berlaku_mulai' => null]), 'berlaku_mulai');
        $this->assertDitolak(fn () => $this->ajukan($this->bendahara, $citra, ['berlaku_mulai' => '2027-05', 'berlaku_sampai' => '2027-04']), 'berlaku_sampai');

        $this->ajukan($this->bendahara, $citra);
        $this->assertDitolak(fn () => $this->ajukan($this->operator, $citra), 'sasaran');

        foreach ([StatusMurid::Lulus, StatusMurid::Pindah, StatusMurid::Keluar] as $status) {
            $keluar = Murid::factory()->sudahKeluar($status)->create();
            $this->assertTanpaIzin(fn () => $this->ajukan($this->kepala, $keluar));
        }

        $this->assertSame(1, KeringananMurid::query()->count());
    }

    public function test_keringanan_satu_tagihan_sebagian_tidak_di_bawah_terbayar(): void
    {
        $murid = $this->buatMurid();
        $tagihan = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 100_000]);
        $this->bayarUji($tagihan, 40_000);

        $this->assertDitolak(fn () => app(BeriKeringanan::class)->handle($this->bendahara, $tagihan->fresh(), 30_000, 'Kurang mampu'), 'nominal');
        app(BeriKeringanan::class)->handle($this->bendahara, $tagihan->fresh(), 70_000, 'Kurang mampu');
        $this->assertSame(70_000, $tagihan->fresh()->nominal);
        $this->assertSame(StatusTagihan::Sebagian, $tagihan->fresh()->status);

        app(BeriKeringanan::class)->handle($this->operator, $tagihan->fresh(), 40_000, 'Disetujui Kepala RA');
        $this->assertSame(StatusTagihan::Lunas, $tagihan->fresh()->status);
        $this->assertSame(100_000, $tagihan->fresh()->nominal_penuh);
        $this->assertSame(2, KeringananTagihan::query()->where('jenis', KeringananTagihan::SATU_TAGIHAN)->count());

        $tertahan = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Tertahan', 'nominal' => 100_000]);
        $this->bayarUji($tertahan, 10_000, ubah: ['status' => StatusPembayaran::MenungguVerifikasi]);
        $this->assertDitolak(fn () => app(BeriKeringanan::class)->handle($this->bendahara, $tertahan->fresh(), 50_000, 'Coba'), 'nominal');

        $this->assertTanpaIzin(fn () => app(BeriKeringanan::class)->handle($this->guru, $tertahan->fresh(), 50_000, 'Coba'));
    }

    public function test_ringankan_tunggakan_contoh_bu_siti(): void
    {
        $anak = $this->buatMurid(['nama_lengkap' => 'Anak Bu Siti']);
        $okt = $this->buatTagihanUji($anak, KodeJenisTagihan::Spp, ['nama' => 'SPP Oktober 2026', 'bulan' => '2026-10-01', 'nominal' => 300_000, 'jatuh_tempo' => '2026-10-31']);
        $nov = $this->buatTagihanUji($anak, KodeJenisTagihan::Spp, ['nama' => 'SPP November 2026', 'bulan' => '2026-11-01', 'nominal' => 300_000, 'jatuh_tempo' => '2026-11-30']);
        $des = $this->buatTagihanUji($anak, KodeJenisTagihan::Spp, ['nama' => 'SPP Desember 2026', 'bulan' => '2026-12-01', 'nominal' => 300_000, 'jatuh_tempo' => '2026-12-31']);
        $baju = $this->buatTagihanUji($anak, KodeJenisTagihan::BajuSeragam, ['nama' => 'Baju seragam', 'nominal' => 1_200_000, 'jatuh_tempo' => '2026-08-31']);
        $this->bayarUji($des, 100_000);
        $tertahan = $this->buatTagihanUji($anak, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Outbound', 'nominal' => 50_000, 'jatuh_tempo' => '2027-01-31']);
        $this->bayarUji($tertahan, 50_000, ubah: ['status' => StatusPembayaran::MenungguVerifikasi]);
        $kas = TransaksiKas::query()->count();

        $this->assertSame([$des->id, $nov->id, $okt->id, $baju->id], app(RingankanTunggakan::class)->tagihan($anak)['ikut']->pluck('id')->all());
        $this->assertDitolak(fn () => app(RingankanTunggakan::class)->handle($this->operator, $anak, 1_000_000, 'Kesepakatan', [$des->id => 200_000, $nov->id => 300_000]), 'pembagian');
        $this->assertDitolak(fn () => app(RingankanTunggakan::class)->handle($this->operator, $anak, 2_000_000, 'Kesepakatan'), 'sisa');

        app(RingankanTunggakan::class)->handle($this->kepala, $anak, 1_000_000, 'Kesepakatan dengan Kepala RA');

        $this->assertSame(StatusTagihan::Lunas, $des->fresh()->status);
        $this->assertSame(100_000, $des->fresh()->nominal);
        $this->assertSame(StatusTagihan::Dibatalkan, $nov->fresh()->status);
        $this->assertSame(StatusTagihan::Dibatalkan, $okt->fresh()->status);
        $this->assertSame(1_000_000, $baju->fresh()->nominal);
        $this->assertSame(50_000, $tertahan->fresh()->nominal);
        $this->assertSame($kas, TransaksiKas::query()->count(), 'Kas tidak berubah.');

        $catatan = KeringananTagihan::query()->where('jenis', KeringananTagihan::TUNGGAKAN)->sole();
        $this->assertSame(2_000_000, $catatan->sisa_sebelum);
        $this->assertSame(1_000_000, $catatan->sisa_sesudah);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::TagihanRingankanTunggakan->value)->exists());

        $this->assertTanpaIzin(fn () => app(RingankanTunggakan::class)->handle($this->guru, $anak, 500_000, 'x'));
    }

    public function test_portal_menampilkan_persen_tanpa_kategori_dan_alasan(): void
    {
        $citra = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($citra->id);
        $this->ajukan($this->kepala, $citra, ['keterangan' => 'Rahasia keluarga uji.']);
        app(BuatSppBulanan::class)->handle(null, '2027-03');

        $this->actingAs($wali)->get('portal/tagihan')
            ->assertOk()
            ->assertSee('Keringanan 50%')
            ->assertSee('Rp160.000')
            ->assertDontSee('Rahasia keluarga uji.')
            ->assertDontSee('Yatim');
    }

    public function test_rekap_per_bulan_dan_kategori_tanpa_tagihan_dibatalkan(): void
    {
        $citra = $this->buatMurid();
        $dodi = $this->buatMurid();
        $this->ajukan($this->kepala, $citra);
        $this->ajukan($this->kepala, $dodi, ['kategori' => 'kurang_mampu', 'persen' => 25]);
        app(BuatSppBulanan::class)->handle(null, '2027-03');
        $this->spp($dodi, '2027-03')->update(['status' => StatusTagihan::Dibatalkan]);

        $tagihan = $this->buatTagihanUji($citra, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 100_000]);
        app(BeriKeringanan::class)->handle($this->bendahara, $tagihan, 70_000, 'Kurang mampu');

        $rekap = app(RekapKeringanan::class)->handle(2027);

        $this->assertSame(80_000, $rekap['baris']['2027-03']['nilai']['yatim']);
        $this->assertSame(0, $rekap['baris']['2027-03']['nilai']['kurang_mampu']);
        $this->assertSame(30_000, $rekap['baris']['2027-03']['nilai'][RekapKeringanan::TAGIHAN]);
        $this->assertSame(110_000, $rekap['baris']['2027-03']['total']);
        $this->assertSame(110_000, $rekap['jumlah']);
        $this->assertSame(0, app(RekapKeringanan::class)->handle(2026)['jumlah']);
    }

    public function test_masa_berlaku_keringanan_yang_digantikan_sebelum_mulai_tidak_terbalik(): void
    {
        $biasa = new KeringananMurid(['sasaran' => 'spp', 'berlaku_mulai' => '2026-12-01', 'berlaku_sampai' => '2027-02-01']);
        $this->assertSame('Desember 2026 – Februari 2027', $biasa->masaBerlaku());

        // Keringanan pengganti mulai di bulan yang sama, sehingga yang lama berakhir sebulan sebelum mulainya.
        $diganti = new KeringananMurid(['sasaran' => 'spp', 'berlaku_mulai' => '2026-12-01', 'berlaku_sampai' => '2026-11-01']);
        $this->assertSame('Digantikan sebelum berlaku', $diganti->masaBerlaku());
    }
}
