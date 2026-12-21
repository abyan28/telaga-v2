<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BatalkanPembayaran;
use App\Actions\Keuangan\BatalkanPenarikan;
use App\Actions\Keuangan\BatalkanSetoran;
use App\Actions\Keuangan\BayarDariTabungan;
use App\Actions\Keuangan\BayarPenagihanDariTabungan;
use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\PostingSetoran;
use App\Actions\Keuangan\SerahkanTabungan;
use App\Actions\Keuangan\SetoranLangsung;
use App\Actions\Keuangan\SimpanSetoranKelas;
use App\Actions\Keuangan\TarikTabungan;
use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\MetodePembayaran;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Keuangan\Penagihan;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Keuangan\SetoranTabunganRincian;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Keuangan\PembayaranSah;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Keuangan\PembagianTabungan;
use App\Support\Wali\SyaratKeuanganWali;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Tabungan: setoran kelas dan posting, setoran langsung, bayar tagihan dari tabungan, penarikan, pembatalan,
 * pembagian akhir tahun, syarat wali, serta izin dan batas data (alur 7, spec 3.7).
 */
class TabunganTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use GambarUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private Akun $wali;

    private Akun $pendamping;

    private Akun $waliLain;

    private AkunKas $tunai;

    private AkunKas $bank;

    private Kelas $kelas;

    private Kelas $kelasLain;

    private Murid $aisyah;

    private Murid $bima;

    private Murid $citra;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 100_000]);
        $this->bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah', 'saldo_awal' => 0]);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), [
            'akun_kas_tunai_bawaan_id' => $this->tunai->id,
            'akun_kas_tabungan_bawaan_id' => $this->tunai->id,
        ]);

        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($tahun, 'A1');
        $this->kelasLain = $this->buatKelas($tahun, 'A2');
        $this->wali = $this->buatGuru('Bu Wali');
        $this->pendamping = $this->buatGuru('Bu Pendamping');
        $this->waliLain = $this->buatGuru('Bu Lain');
        $this->buatPenugasan($this->kelas, $this->wali, JenisPenugasan::WaliKelas, '2026-07-12');
        $this->buatPenugasan($this->kelas, $this->pendamping, JenisPenugasan::GuruPendamping, '2026-07-12');
        $this->buatPenugasan($this->kelasLain, $this->waliLain, JenisPenugasan::WaliKelas, '2026-07-12');

        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah', 'ibu_nama' => 'Ibu Aisyah', 'ayah_nama' => 'Ayah Aisyah']);
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima', 'ibu_nama' => 'Ibu Bima']);
        $this->citra = $this->buatMurid(['nama_lengkap' => 'Citra', 'ibu_nama' => 'Ibu Citra']);
        $this->tempatkan($this->aisyah, $this->kelas, '2026-07-12');
        $this->tempatkan($this->bima, $this->kelas, '2026-07-12');
        $this->tempatkan($this->citra, $this->kelasLain, '2026-07-12');
    }

    private function assertDitolak(callable $kerja, string $isian): void
    {
        try {
            $kerja();
            $this->fail("Seharusnya ditolak pada isian {$isian}.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($isian, $e->errors());
        }
    }

    private function assertTidakBerizin(callable $kerja): void
    {
        try {
            $kerja();
            $this->fail('Seharusnya ditolak karena tidak berizin.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    private function saldo(Murid $murid): int
    {
        return app(BukuTabungan::class)->saldo($murid);
    }

    private function saldoKas(AkunKas $akun): int
    {
        return app(BukuKas::class)->saldo($akun);
    }

    /**
     * Setoran kelas A1 oleh wali kelas.
     *
     * @param  array<int, int|null>  $nominal  id murid ke nominal
     */
    private function setorKelas(array $nominal, string $tanggal = '2027-03-09', ?Akun $oleh = null): SetoranTabungan
    {
        return app(SimpanSetoranKelas::class)->handle($oleh ?? $this->wali, [
            'kelas_id' => $this->kelas->id,
            'tanggal' => $tanggal,
            'rincian' => array_map(fn (int $id, ?int $n): array => ['murid_id' => $id, 'nominal' => $n], array_keys($nominal), $nominal),
        ]);
    }

    /**
     * Setoran langsung yang menambah saldo murid seketika.
     */
    private function setorLangsung(Murid $murid, int $nominal, ?AkunKas $akun = null): SetoranTabungan
    {
        return app(SetoranLangsung::class)->handle($this->bendahara, [
            'murid_id' => $murid->id, 'tanggal' => '2027-03-09', 'nominal' => $nominal, 'akun_kas_id' => ($akun ?? $this->tunai)->id,
        ]);
    }

    // Setoran kelas dan posting

    public function test_setoran_kelas_baru_menambah_saldo_setelah_diposting(): void
    {
        $setoran = $this->setorKelas([$this->aisyah->id => 10_000, $this->bima->id => 5_000]);

        $this->assertSame(StatusSetoran::Dicatat, $setoran->status);
        $this->assertSame(0, $this->saldo($this->aisyah));
        $this->assertSame(0, MutasiTabungan::query()->count());
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::TabunganSetorKelas->value)->exists());

        app(PostingSetoran::class)->handle($this->bendahara, $setoran, ['tanggal_diposting' => '2027-03-10']);

        $setoran->refresh();
        $this->assertSame(StatusSetoran::Diposting, $setoran->status);
        $this->assertSame($this->tunai->id, $setoran->akun_kas_id);
        $this->assertSame(10_000, $this->saldo($this->aisyah));
        $this->assertSame(5_000, $this->saldo($this->bima));
        $this->assertSame(2, MutasiTabungan::query()->where('jenis', JenisMutasiTabungan::Setoran)->count());
        $titipan = TransaksiKas::query()->where('setoran_tabungan_id', $setoran->id)->sole();
        $this->assertSame(JenisTransaksiKas::TitipanMasuk, $titipan->jenis);
        $this->assertSame(15_000, $titipan->nominal);
        $this->assertSame('2027-03-10', $titipan->tanggal->toDateString());
        $this->assertSame(115_000, $this->saldoKas($this->tunai));
    }

    public function test_hanya_wali_kelas_yang_berlaku_dapat_mencatat_setoran_kelas_itu(): void
    {
        $this->assertDitolak(fn () => $this->setorKelas([$this->aisyah->id => 1_000], oleh: $this->pendamping), 'kelas_id');
        $this->assertDitolak(fn () => $this->setorKelas([$this->aisyah->id => 1_000], oleh: $this->waliLain), 'kelas_id');
        $this->assertDitolak(fn () => $this->setorKelas([$this->aisyah->id => 1_000], oleh: Akun::factory()->berperan(PeranBawaan::Admin)->create()), 'kelas_id');
        $this->assertTidakBerizin(fn () => $this->setorKelas([$this->aisyah->id => 1_000], oleh: $this->bendahara));

        // Penugasan yang belum berlaku pada tanggal setoran.
        $baru = $this->buatGuru('Bu Baru');
        $this->buatPenugasan($this->kelasLain, $baru, JenisPenugasan::WaliKelas, '2027-03-05');
        $isian = ['kelas_id' => $this->kelasLain->id, 'rincian' => [['murid_id' => $this->citra->id, 'nominal' => 1_000]]];
        $this->assertDitolak(fn () => app(SimpanSetoranKelas::class)->handle($baru, [...$isian, 'tanggal' => '2027-03-04']), 'kelas_id');
        $this->assertSame(StatusSetoran::Dicatat, app(SimpanSetoranKelas::class)->handle($baru, [...$isian, 'tanggal' => '2027-03-05'])->status);

        // Murid di luar kelas, tanpa nominal, atau tanggal setelah hari ini.
        $this->assertDitolak(fn () => $this->setorKelas([$this->citra->id => 1_000]), 'rincian');
        $this->assertDitolak(fn () => $this->setorKelas([$this->aisyah->id => null]), 'rincian');
        $this->assertDitolak(fn () => $this->setorKelas([$this->aisyah->id => 1_000], '2027-03-11'), 'tanggal');
    }

    public function test_pencatat_dapat_mengubah_dan_membatalkan_selama_dicatat(): void
    {
        $setoran = $this->setorKelas([$this->aisyah->id => 10_000]);

        $ubah = app(SimpanSetoranKelas::class)->handle($this->wali, ['tanggal' => '2027-03-08', 'rincian' => [
            ['murid_id' => $this->aisyah->id, 'nominal' => 12_000], ['murid_id' => $this->bima->id, 'nominal' => 3_000],
        ]], $setoran);
        $this->assertSame('2027-03-08', $ubah->tanggal->toDateString());
        $this->assertSame([12_000, 3_000], $ubah->rincian()->orderBy('murid_id')->pluck('nominal_dicatat')->all());
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::TabunganUbahSetoran->value)->exists());

        // Wali kelas lain tidak dapat mengubah catatan ini.
        $this->assertTidakBerizin(fn () => app(SimpanSetoranKelas::class)->handle($this->waliLain, ['tanggal' => '2027-03-08', 'rincian' => [['murid_id' => $this->aisyah->id, 'nominal' => 1]]], $setoran));
        $this->assertDitolak(fn () => app(BatalkanSetoran::class)->handle($this->wali, $setoran, ' '), 'alasan');

        app(BatalkanSetoran::class)->handle($this->wali, $setoran, 'Salah tanggal');
        $this->assertSame(StatusSetoran::Dibatalkan, $setoran->fresh()?->status);
        $this->assertSame(0, MutasiTabungan::query()->count());
    }

    public function test_setoran_yang_sudah_diposting_tidak_dapat_diubah_atau_dibatalkan_pencatat(): void
    {
        $setoran = $this->setorKelas([$this->aisyah->id => 10_000]);
        app(PostingSetoran::class)->handle($this->bendahara, $setoran, ['tanggal_diposting' => '2027-03-10']);
        $setoran->refresh();

        $this->assertTidakBerizin(fn () => app(SimpanSetoranKelas::class)->handle($this->wali, ['tanggal' => '2027-03-09', 'rincian' => [['murid_id' => $this->aisyah->id, 'nominal' => 1]]], $setoran));
        $this->assertTidakBerizin(fn () => app(BatalkanSetoran::class)->handle($this->wali, $setoran, 'Salah'));
        $this->assertDitolak(fn () => app(PostingSetoran::class)->handle($this->bendahara, $setoran, ['tanggal_diposting' => '2027-03-10']), 'tanggal_diposting');
    }

    public function test_posting_dengan_nominal_berbeda_wajib_keterangan_dan_nominal_nol_tanpa_mutasi(): void
    {
        $setoran = $this->setorKelas([$this->aisyah->id => 10_000, $this->bima->id => 5_000]);
        $rincian = $setoran->rincian()->orderBy('murid_id')->get();
        $isian = fn (?string $keterangan): array => ['tanggal_diposting' => '2027-03-10', 'akun_kas_id' => $this->bank->id, 'rincian' => [
            ['id' => $rincian[0]->id, 'nominal_diterima' => 8_000, 'keterangan' => $keterangan],
            ['id' => $rincian[1]->id, 'nominal_diterima' => 0, 'keterangan' => 'Tidak membawa uang'],
        ]];

        $this->assertDitolak(fn () => app(PostingSetoran::class)->handle($this->bendahara, $setoran, $isian(null)), 'rincian');
        app(PostingSetoran::class)->handle($this->bendahara, $setoran, $isian('Uang kurang 2.000'));

        $this->assertSame(8_000, $this->saldo($this->aisyah));
        $this->assertSame(0, $this->saldo($this->bima));
        $this->assertSame(1, MutasiTabungan::query()->count());
        $this->assertSame(8_000, TransaksiKas::query()->where('setoran_tabungan_id', $setoran->id)->sole()->nominal);
        $this->assertSame(8_000, $this->saldoKas($this->bank));
        $aisyah = SetoranTabunganRincian::query()->findOrFail($rincian[0]->id);
        $this->assertSame(10_000, $aisyah->nominal_dicatat);
        $this->assertSame('Uang kurang 2.000', $aisyah->keterangan);
    }

    public function test_posting_ditolak_sebelum_tanggal_setoran_dan_boleh_bertanggal_bulan_lalu(): void
    {
        $setoran = $this->setorKelas([$this->aisyah->id => 10_000], '2027-02-25');

        $this->assertDitolak(fn () => app(PostingSetoran::class)->handle($this->bendahara, $setoran, ['tanggal_diposting' => '2027-02-24']), 'tanggal_diposting');
        // Tanpa tutup buku (Task 14.8), tanggal bulan lalu diterima.
        $this->assertSame(StatusSetoran::Diposting, app(PostingSetoran::class)->handle($this->bendahara, $setoran, ['tanggal_diposting' => '2027-02-26'])->status);
    }

    public function test_mutasi_tabungan_ditolak_sebelum_tanggal_mulai_pembukuan(): void
    {
        $mulai = app(BukuKas::class)->tanggalMulai();
        $this->assertNotNull($mulai);

        $this->assertDitolak(fn () => app(BukuTabungan::class)->catat(app(BukuTabungan::class)->rekening($this->aisyah), [
            'jenis' => JenisMutasiTabungan::Setoran, 'tanggal' => $mulai->copy()->subDay()->toDateString(), 'nominal' => 10_000,
        ], $this->bendahara), 'tanggal');
    }

    public function test_setoran_langsung_langsung_diposting(): void
    {
        $setoran = $this->setorLangsung($this->bima, 20_000, $this->bank);

        $this->assertSame(StatusSetoran::Diposting, $setoran->status);
        $this->assertNull($setoran->kelas_id);
        $this->assertSame(20_000, $this->saldo($this->bima));
        $this->assertSame(20_000, $this->saldoKas($this->bank));
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::TabunganSetorLangsung->value)->exists());
    }

    // Saldo tidak pernah kurang dari nol

    public function test_check_database_menolak_saldo_negatif_yang_ditulis_langsung(): void
    {
        $rekening = app(BukuTabungan::class)->rekening($this->aisyah, kunci: false);

        $this->expectException(QueryException::class);
        DB::table('tabungan')->where('id', $rekening->id)->update(['saldo' => -1]);
    }

    public function test_mutasi_tidak_dapat_diubah_atau_dihapus_lewat_model(): void
    {
        $this->setorLangsung($this->aisyah, 1_000);
        $mutasi = MutasiTabungan::query()->sole();

        $this->expectException(LogicException::class);
        $mutasi->update(['nominal' => 2]);
    }

    // Bayar dari tabungan

    public function test_bayar_dari_tabungan_melunasi_dan_mencatat_kedua_buku_besar(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($this->aisyah->id);
        $this->setorLangsung($this->aisyah, 100_000);
        $kegiatan = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 60_000]);
        $kasSebelum = $this->saldoKas($this->tunai);

        $pembayaran = app(BayarDariTabungan::class)->handle($this->bendahara, ['murid_id' => $this->aisyah->id, 'tagihan' => [$kegiatan->id]]);

        $this->assertSame(CaraPembayaran::DariTabungan, $pembayaran->cara);
        $this->assertSame(MetodePembayaran::Tabungan, $pembayaran->metode);
        $this->assertNotNull($pembayaran->nomor_kuitansi);
        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($kegiatan));
        $this->assertSame(40_000, $this->saldo($this->aisyah));
        $mutasi = MutasiTabungan::query()->where('pembayaran_id', $pembayaran->id)->sole();
        $this->assertSame(JenisMutasiTabungan::BayarTagihan, $mutasi->jenis);
        $this->assertSame(60_000, TransaksiKas::query()->where('mutasi_tabungan_id', $mutasi->id)->where('jenis', JenisTransaksiKas::TitipanKeluar)->sole()->nominal);
        $this->assertSame(60_000, TransaksiKas::query()->where('pembayaran_id', $pembayaran->id)->where('jenis', JenisTransaksiKas::Masuk)->sole()->nominal);
        $this->assertSame($kasSebelum, $this->saldoKas($this->tunai));
        Notification::assertSentTo($wali, PembayaranSah::class);
    }

    public function test_bayar_dari_tabungan_boleh_sebagian_untuk_semua_jenis_dan_menolak_bukti_menunggu(): void
    {
        $this->setorLangsung($this->aisyah, 100_000);
        $pangkal = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::UangPangkal, ['nama' => 'Uang Pangkal', 'nominal' => 300_000]);
        $spp = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP Maret 2027', 'bulan' => '2027-03-01', 'nominal' => 160_000]);
        $bayar = fn (array $tagihan) => app(BayarDariTabungan::class)->handle($this->bendahara, ['murid_id' => $this->aisyah->id, 'tagihan' => $tagihan]);

        // Tagihan murid lain: ditolak.
        $this->assertDitolak(fn () => $bayar([$this->buatTagihanUji($this->bima)->id]), 'tagihan');

        // Tidak boleh dicicil dan saldo kurang: dibayar sebagian sebesar saldo (keputusan 185, Task 14.9).
        $pembayaran = $bayar([$spp->id]);
        $this->assertSame(100_000, $pembayaran->jumlah);
        $this->assertSame(StatusTagihan::Sebagian, $this->statusTagihan($spp));
        $this->assertSame(0, $this->saldo($this->aisyah));
        // Saldo nol: ditolak, saldo tidak pernah di bawah nol.
        $this->assertDitolak(fn () => $bayar([$pangkal->id]), 'tagihan');

        // Sisa SPP dibayar wali dengan aturan cicil biasa: bagian harus sama dengan sisanya.
        $sppSegar = Tagihan::query()->findOrFail($spp->id);
        $this->assertSame(60_000, $sppSegar->sisa());
        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, ['tagihan' => [$spp->id], 'jumlah' => 30_000, 'metode' => 'tunai', 'tanggal_bayar' => '2027-03-10', 'pembagian' => [$spp->id => 30_000]]), 'pembagian');
        app(CatatPembayaran::class)->handle($this->bendahara, ['tagihan' => [$spp->id], 'jumlah' => 60_000, 'metode' => 'tunai', 'tanggal_bayar' => '2027-03-10']);
        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($spp));

        // Boleh dicicil: dibayar sebesar saldo.
        $this->setorLangsung($this->aisyah, 100_000);
        $this->assertSame(100_000, $bayar([$pangkal->id])->jumlah);
        $this->assertSame(StatusTagihan::Sebagian, $this->statusTagihan($pangkal));
        $this->assertSame(0, $this->saldo($this->aisyah));

        // Tagihan berbukti Menunggu verifikasi: ditolak.
        $this->setorLangsung($this->aisyah, 50_000);
        $kegiatan = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 50_000]);
        $waliAkun = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $waliAkun->anak()->attach($this->aisyah->id);
        app(UnggahBuktiPembayaran::class)->handle($waliAkun, [
            'tagihan' => [$kegiatan->id], 'jumlah' => 50_000, 'tanggal_bayar' => '2027-03-09', 'bank_asal' => 'BRI', 'akun_kas_id' => $this->bank->id,
        ], UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg()));
        $this->assertDitolak(fn () => $bayar([$kegiatan->id]), 'tagihan');
    }

    /**
     * Semua kemungkinan bayar sebagian dari tabungan (Task 14.9): beberapa tagihan tidak boleh dicicil dari yang paling
     * lama, saldo habis sebelum tagihan terakhir, pembatalan mengembalikan saldo dan status, serta pencairan akhir tahun.
     */
    public function test_bayar_sebagian_dari_tabungan_beberapa_tagihan_pembatalan_dan_pencairan(): void
    {
        $maret = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP Maret 2027', 'bulan' => '2027-03-01', 'nominal' => 160_000, 'jatuh_tempo' => '2027-03-10']);
        $april = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP April 2027', 'bulan' => '2027-04-01', 'nominal' => 160_000, 'jatuh_tempo' => '2027-04-10']);
        $kegiatan = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 50_000, 'jatuh_tempo' => '2027-05-31']);
        $bayar = fn (array $tagihan) => app(BayarDariTabungan::class)->handle($this->bendahara, ['murid_id' => $this->aisyah->id, 'tagihan' => $tagihan]);

        // Saldo 200.000: Maret lunas, April sebagian 40.000, walau keduanya tidak boleh dicicil.
        $this->setorLangsung($this->aisyah, 200_000);
        $pembayaran = $bayar([$april->id, $maret->id]);
        $this->assertSame([$maret->id => 160_000, $april->id => 40_000], $pembayaran->pembagian()->pluck('jumlah', 'tagihan_id')->all());
        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($maret));
        $this->assertSame(StatusTagihan::Sebagian, $this->statusTagihan($april));
        $this->assertSame(0, $this->saldo($this->aisyah));

        // Pembatalan mengembalikan saldo dan status, dan kas tetap seimbang.
        $kasSebelum = $this->saldoKas($this->tunai);
        app(BatalkanPembayaran::class)->handle($this->bendahara, $pembayaran, 'Salah pilih');
        $this->assertSame(200_000, $this->saldo($this->aisyah));
        $this->assertSame(StatusTagihan::BelumDibayar, $this->statusTagihan($april));
        $this->assertSame($kasSebelum, $this->saldoKas($this->tunai));

        // Saldo habis sebelum sampai ke tagihan terakhir yang dipilih: ditolak tanpa mengubah apa pun.
        $this->assertDitolak(fn () => $bayar([$maret->id, $april->id, $kegiatan->id]), 'tagihan');
        $this->assertSame(200_000, $this->saldo($this->aisyah));

        // Pencairan akhir tahun memakai aturan yang sama: April dipotong sebagian, orang tua menerima nol.
        Carbon::setTestNow('2027-05-20 09:00:00');
        $hasil = app(SerahkanTabungan::class)->handle($this->bendahara, $this->aisyah, ['tagihan' => [$maret->id, $april->id], 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu Aisyah']);
        $this->assertSame(['potongan' => 200_000, 'diterima' => 0], $hasil);
        $this->assertSame(StatusTagihan::Sebagian, $this->statusTagihan($april));
        $this->assertSame(0, $this->saldo($this->aisyah));
    }

    public function test_bayar_sekaligus_satu_penagihan_membayar_sebagian_dan_melewati_saldo_nol(): void
    {
        $penagihan = Penagihan::query()->create(['jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::BiayaKegiatan)->id, 'nama' => 'Outbound', 'nominal' => 50_000, 'jatuh_tempo' => '2027-05-31', 'sasaran' => ['label' => 'Kelas A1']]);
        $tagihan = [];

        foreach ([$this->aisyah, $this->bima, $this->citra] as $murid) {
            $tagihan[$murid->id] = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['penagihan_id' => $penagihan->id]);
        }

        $this->setorLangsung($this->aisyah, 70_000);
        $this->setorLangsung($this->bima, 30_000);

        $hasil = app(BayarPenagihanDariTabungan::class)->handle($this->bendahara, $penagihan);

        // Bima (saldo 30.000 untuk tagihan 50.000 yang tidak boleh dicicil) kini dibayar sebagian (Task 14.9).
        $this->assertSame(2, $hasil['dibayar']);
        // Temuan gerbang 3.11 (T11): alasan singkat tanpa mengulang nama murid, karena nama sudah jadi judul butir.
        $this->assertSame(['Citra' => 'Saldo tabungan nol.'], $hasil['dilewati']);
        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($tagihan[$this->aisyah->id]));
        $this->assertSame(StatusTagihan::Sebagian, $this->statusTagihan($tagihan[$this->bima->id]));
        $this->assertSame(20_000, $this->saldo($this->aisyah));
        $this->assertSame(0, $this->saldo($this->bima));
    }

    // Penarikan

    public function test_penarikan_aturan_penerima_keterangan_dan_saldo(): void
    {
        $this->setorLangsung($this->aisyah, 50_000);
        $tarik = fn (array $ubah = []) => app(TarikTabungan::class)->handle($this->bendahara, array_merge([
            'murid_id' => $this->aisyah->id, 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'nominal' => 20_000,
            'penerima' => 'Ibu Aisyah', 'keterangan' => 'Biaya berobat',
        ], $ubah));

        $this->assertDitolak(fn () => $tarik(['penerima' => 'Orang Lain']), 'penerima');
        // Murid Aktif, Maret bukan bulan pembagian (Mei): keterangan wajib.
        $this->assertDitolak(fn () => $tarik(['keterangan' => null]), 'keterangan');
        $this->assertDitolak(fn () => $tarik(['nominal' => 50_001]), 'nominal');

        $mutasi = $tarik();
        $this->assertSame(30_000, $this->saldo($this->aisyah));
        $this->assertSame(130_000, $this->saldoKas($this->tunai));
        $this->assertSame(JenisTransaksiKas::TitipanKeluar, TransaksiKas::query()->where('mutasi_tabungan_id', $mutasi->id)->sole()->jenis);

        // Murid pindah boleh menarik kapan saja tanpa keterangan, termasuk dari nama akun wali.
        $this->aisyah->update(['status' => StatusMurid::Pindah]);
        $waliAkun = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Pak Wali Aisyah']);
        $waliAkun->anak()->attach($this->aisyah->id);
        $tarik(['keterangan' => null, 'nominal' => 30_000, 'penerima' => 'Pak Wali Aisyah']);
        $this->assertSame(0, $this->saldo($this->aisyah));
    }

    /**
     * Temuan gerbang 3.11 (T1, opsi A): murid tanpa nama ayah, nama ibu, dan akun wali tetap dapat menarik tabungan
     * dengan nama penerima yang diketik Bendahara. Jika daftar ada isinya, penerima tetap harus dari daftar.
     */
    public function test_murid_tanpa_data_orang_tua_menarik_dengan_nama_penerima_yang_diketik(): void
    {
        $evi = $this->buatMurid(['nama_lengkap' => 'Evi', 'ayah_nama' => null, 'ibu_nama' => null]);
        $this->tempatkan($evi, $this->kelas, '2026-07-12');
        $this->setorLangsung($evi, 50_000);
        $tarik = fn (array $ubah = []) => app(TarikTabungan::class)->handle($this->bendahara, array_merge([
            'murid_id' => $evi->id, 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'nominal' => 10_000,
            'penerima' => '  Nenek Evi ', 'keterangan' => 'Keperluan mendesak',
        ], $ubah));

        $this->assertSame([], $evi->pilihanPenerimaTabungan());
        $this->assertDitolak(fn () => $tarik(['penerima' => '   ']), 'penerima');

        $mutasi = $tarik();
        $this->assertSame('Nenek Evi', $mutasi->penerima);
        $this->assertSame(40_000, $this->saldo($evi));

        $hasil = app(SerahkanTabungan::class)->handle($this->bendahara, $evi, ['akun_kas_id' => $this->tunai->id, 'penerima' => 'Paman Evi']);
        $this->assertSame(['potongan' => 0, 'diterima' => 40_000], $hasil);
        $this->assertSame(0, $this->saldo($evi));
    }

    /**
     * Temuan gerbang 3.11 (T11): riwayat penarikan pembagian akhir tahun tidak menulis "Pembagian akhir tahun" dua kali.
     */
    public function test_riwayat_pembagian_akhir_tahun_tanpa_keterangan_ganda(): void
    {
        $this->setorLangsung($this->bima, 40_000);

        app(SerahkanTabungan::class)->handle($this->bendahara, $this->bima, ['akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu Bima']);

        $riwayat = app(BukuTabungan::class)->riwayat($this->bima);
        $this->assertSame('Diterima Ibu Bima · Pembagian akhir tahun', $riwayat[0]['keterangan']);
    }

    public function test_penarikan_ditolak_jika_saldo_akun_kas_kurang(): void
    {
        $this->setorLangsung($this->aisyah, 50_000, $this->bank);
        $kecil = AkunKas::factory()->create(['nama' => 'Kas Kecil', 'saldo_awal' => 10_000]);

        $this->assertDitolak(fn () => app(TarikTabungan::class)->handle($this->bendahara, [
            'murid_id' => $this->aisyah->id, 'tanggal' => '2027-03-10', 'akun_kas_id' => $kecil->id, 'nominal' => 40_000, 'penerima' => 'Ibu Aisyah', 'keterangan' => 'Uji',
        ]), 'nominal');
        $this->assertSame(50_000, $this->saldo($this->aisyah));
    }

    // Pembatalan

    public function test_pembatalan_setoran_diposting_ditolak_jika_uangnya_sudah_terpakai(): void
    {
        $setoran = $this->setorLangsung($this->aisyah, 50_000);
        $mutasi = app(TarikTabungan::class)->handle($this->bendahara, [
            'murid_id' => $this->aisyah->id, 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'nominal' => 30_000, 'penerima' => 'Ibu Aisyah', 'keterangan' => 'Uji',
        ]);

        $this->assertDitolak(fn () => app(BatalkanSetoran::class)->handle($this->bendahara, $setoran, 'Salah murid'), 'alasan');

        app(BatalkanPenarikan::class)->handle($this->bendahara, $mutasi, 'Batal ambil');
        $this->assertSame(50_000, $this->saldo($this->aisyah));
        $this->assertDitolak(fn () => app(BatalkanPenarikan::class)->handle($this->bendahara, $mutasi, 'Lagi'), 'alasan');

        app(BatalkanSetoran::class)->handle($this->bendahara, $setoran, 'Salah murid');
        $this->assertSame(0, $this->saldo($this->aisyah));
        $this->assertSame(100_000, $this->saldoKas($this->tunai));
        $this->assertSame(StatusSetoran::Dibatalkan, $setoran->fresh()?->status);
    }

    public function test_pembatalan_pembayaran_dari_tabungan_mengembalikan_saldo_dan_membalik_kas(): void
    {
        $this->setorLangsung($this->aisyah, 100_000);
        $kegiatan = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 60_000]);
        $pembayaran = app(BayarDariTabungan::class)->handle($this->bendahara, ['murid_id' => $this->aisyah->id, 'tagihan' => [$kegiatan->id]]);
        // Uang di kas dipakai habis, agar pembalikan uang masuk lebih dulu akan membuat saldo kurang dari nol.
        $keluar = KategoriKas::query()->create(['nama' => 'ATK', 'arah' => ArahKategori::Keluar]);
        app(CatatKas::class)->handle($this->bendahara, ['jenis' => 'keluar', 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'kategori_kas_id' => $keluar->id, 'nominal' => 140_000]);

        app(BatalkanPembayaran::class)->handle($this->bendahara, $pembayaran, 'Salah tagihan');

        $this->assertSame(100_000, $this->saldo($this->aisyah));
        $this->assertSame(StatusTagihan::BelumDibayar, $this->statusTagihan($kegiatan));
        $this->assertSame(60_000, $this->saldoKas($this->tunai));
        $this->assertSame(2, TransaksiKas::query()->whereNotNull('membatalkan_id')->count());
    }

    public function test_pembalik_bulan_lalu_bertanggal_catatan_semula(): void
    {
        $setoran = app(SetoranLangsung::class)->handle($this->bendahara, ['murid_id' => $this->aisyah->id, 'tanggal' => '2027-02-20', 'nominal' => 10_000]);

        app(BatalkanSetoran::class)->handle($this->bendahara, $setoran, 'Salah');

        $this->assertSame('2027-02-20', MutasiTabungan::query()->whereNotNull('membatalkan_id')->sole()->tanggal->toDateString());
        $this->assertSame('2027-02-20', TransaksiKas::query()->whereNotNull('membatalkan_id')->sole()->tanggal->toDateString());
    }

    // Pembagian akhir tahun

    public function test_pembagian_akhir_tahun_memotong_tunggakan_lalu_menyerahkan_sisanya(): void
    {
        Carbon::setTestNow('2027-05-20 09:00:00');
        $this->setorLangsung($this->aisyah, 500_000);
        $sppLama = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP Maret 2027', 'bulan' => '2027-03-01', 'nominal' => 160_000, 'jatuh_tempo' => '2027-03-10']);
        $sppApril = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP April 2027', 'bulan' => '2027-04-01', 'nominal' => 160_000, 'jatuh_tempo' => '2027-04-10']);
        $sppMei = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP Mei 2027', 'bulan' => '2027-05-01', 'nominal' => 160_000, 'jatuh_tempo' => '2027-05-31']);

        // Usulan: tunggakan saja (Mei belum jatuh tempo), dari yang paling lama.
        $usulan = PembagianTabungan::usulanTagihan($this->aisyah);
        $this->assertEqualsCanonicalizing([$sppLama->id, $sppApril->id], $usulan);
        $this->assertSame([$sppLama->id => 160_000, $sppApril->id => 160_000], PembagianTabungan::potongan($this->aisyah, $usulan, 500_000));

        // Bendahara boleh menambah SPP Mei yang belum jatuh tempo. Jika saldo tidak cukup melunasinya, Mei dipotong sebagian
        // sebesar sisa saldo walau SPP tidak boleh dicicil (Task 14.9).
        $this->assertSame([$sppLama->id => 160_000, $sppApril->id => 160_000, $sppMei->id => 160_000], PembagianTabungan::potongan($this->aisyah, [...$usulan, $sppMei->id], 500_000));
        $this->assertSame([$sppLama->id => 160_000, $sppApril->id => 160_000, $sppMei->id => 80_000], PembagianTabungan::potongan($this->aisyah, [...$usulan, $sppMei->id], 400_000));
        $this->assertSame([$sppLama->id => 100_000], PembagianTabungan::potongan($this->aisyah, $usulan, 100_000));

        $hasil = app(SerahkanTabungan::class)->handle($this->bendahara, $this->aisyah, ['tagihan' => $usulan, 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu Aisyah']);

        $this->assertSame(['potongan' => 320_000, 'diterima' => 180_000], $hasil);
        $this->assertSame(0, $this->saldo($this->aisyah));
        $this->assertSame(2, MutasiTabungan::query()->where('pembagian_akhir_tahun', true)->count());
        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($sppApril));
        $this->assertDitolak(fn () => app(SerahkanTabungan::class)->handle($this->bendahara, $this->aisyah, ['akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu Aisyah']), 'penerima');
    }

    public function test_serahkan_tanpa_potongan_wajib_penerima(): void
    {
        $this->setorLangsung($this->bima, 40_000);

        $this->assertDitolak(fn () => app(SerahkanTabungan::class)->handle($this->bendahara, $this->bima, ['akun_kas_id' => $this->tunai->id]), 'penerima');
        $this->assertSame(['potongan' => 0, 'diterima' => 40_000], app(SerahkanTabungan::class)->handle($this->bendahara, $this->bima, ['akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu Bima']));
    }

    // Syarat wali

    public function test_saldo_tabungan_menahan_penonaktifan_otomatis_wali_sampai_dicairkan(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($this->bima->id);
        $syarat = app(SyaratKeuanganWali::class);
        $this->assertNotNull($syarat->terpenuhiSejak($wali));

        $this->setorLangsung($this->bima, 40_000);
        $this->assertNull($syarat->terpenuhiSejak($wali));

        Carbon::setTestNow('2027-03-15 10:00:00');
        app(TarikTabungan::class)->handle($this->bendahara, [
            'murid_id' => $this->bima->id, 'tanggal' => '2027-03-15', 'akun_kas_id' => $this->tunai->id, 'nominal' => 40_000, 'penerima' => 'Ibu Bima', 'keterangan' => 'Pindah',
        ]);
        $sejak = app(SyaratKeuanganWali::class)->terpenuhiSejak($wali);
        $this->assertSame('2027-03-15 10:00:00', $sejak?->toDateTimeString());
    }

    // Izin

    public function test_peran_tanpa_izin_tabungan_ditolak(): void
    {
        $this->setorLangsung($this->aisyah, 10_000);
        $mutasi = MutasiTabungan::query()->sole();
        $setoran = SetoranTabungan::query()->sole();

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Operator, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            $this->assertTidakBerizin(fn () => app(SetoranLangsung::class)->handle($akun, ['murid_id' => $this->aisyah->id, 'tanggal' => '2027-03-09', 'nominal' => 1]));
            $this->assertTidakBerizin(fn () => app(BayarDariTabungan::class)->handle($akun, ['murid_id' => $this->aisyah->id, 'tagihan' => [1]]));
            $this->assertTidakBerizin(fn () => app(TarikTabungan::class)->handle($akun, ['murid_id' => $this->aisyah->id, 'tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'nominal' => 1, 'penerima' => 'Ibu Aisyah']));
            $this->assertTidakBerizin(fn () => app(BatalkanPenarikan::class)->handle($akun, $mutasi, 'x'));
            $this->assertTidakBerizin(fn () => app(BatalkanSetoran::class)->handle($akun, $setoran, 'x'));
            $this->assertTidakBerizin(fn () => app(PostingSetoran::class)->handle($akun, $setoran, ['tanggal_diposting' => '2027-03-10']));
            $this->assertTidakBerizin(fn () => app(SerahkanTabungan::class)->handle($akun, $this->aisyah, ['akun_kas_id' => $this->tunai->id]));
        }
    }

    public function test_batas_data_saldo_dan_setoran_untuk_wali_kelas(): void
    {
        $this->setorKelas([$this->aisyah->id => 1_000]);
        app(SimpanSetoranKelas::class)->handle($this->waliLain, ['kelas_id' => $this->kelasLain->id, 'tanggal' => '2027-03-09', 'rincian' => [['murid_id' => $this->citra->id, 'nominal' => 1_000]]]);

        $this->assertSame(['Aisyah', 'Bima'], Murid::query()->tabunganDapatDilihatOleh($this->wali)->orderBy('nama_lengkap')->pluck('nama_lengkap')->all());
        $this->assertSame([], Murid::query()->tabunganDapatDilihatOleh($this->pendamping)->pluck('nama_lengkap')->all());
        $this->assertSame(3, Murid::query()->tabunganDapatDilihatOleh(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create())->count());
        $this->assertSame(0, Murid::query()->tabunganDapatDilihatOleh(Akun::factory()->berperan(PeranBawaan::Operator)->create())->count());

        $this->assertSame([$this->kelas->id], SetoranTabungan::query()->dapatDilihatOleh($this->wali)->pluck('kelas_id')->all());
        $this->assertSame(2, SetoranTabungan::query()->dapatDilihatOleh($this->bendahara)->count());
        $this->assertSame(0, SetoranTabungan::query()->dapatDilihatOleh($this->pendamping)->count());
    }
}
