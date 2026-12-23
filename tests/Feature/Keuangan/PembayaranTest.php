<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BatalkanPembayaran;
use App\Actions\Keuangan\BatalkanPengembalian;
use App\Actions\Keuangan\BatalkanTagihan;
use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\CatatPengembalian;
use App\Actions\Keuangan\SahkanPembayaran;
use App\Actions\Keuangan\TolakPembayaran;
use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Peran;
use App\Notifications\Keuangan\BuktiTransferBaru;
use App\Notifications\Keuangan\PembayaranDitolak;
use App\Notifications\Keuangan\PembayaranSah;
use App\Support\Keuangan\PembagianPembayaran;
use App\Support\Wali\SyaratKeuanganWaliKeuangan;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\DataTagihanUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Pembayaran: pembagian, unggah bukti wali, catat langsung, verifikasi, pembatalan, pengembalian, kuitansi, dan izin
 * (alur 6, spec 3.3).
 */
class PembayaranTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use DataTagihanUji;
    use GambarUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private AkunKas $tunai;

    private AkunKas $bank;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai']);
        $this->bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => $this->tunai->id]);
    }

    /**
     * Wali Aktif yang tertaut ke murid-murid ini.
     */
    private function wali(Murid ...$anak): Akun
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach(array_map(fn (Murid $m): int => $m->id, $anak));

        return $wali;
    }

    /**
     * Tagihan biaya kegiatan (tidak boleh dicicil) atau uang pangkal (boleh dicicil).
     */
    private function tagihan(Murid $murid, int $nominal = 50_000, string $jatuhTempo = '2027-03-31', bool $cicil = false, string $nama = 'Outbound'): Tagihan
    {
        return $this->buatTagihanUji($murid, $cicil ? KodeJenisTagihan::UangPangkal : KodeJenisTagihan::BiayaKegiatan, [
            'nama' => $nama, 'nominal' => $nominal, 'jatuh_tempo' => $jatuhTempo,
        ]);
    }

    /**
     * Isian Catat Pembayaran tunai.
     *
     * @param  list<Tagihan>  $tagihan
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(array $tagihan, int $jumlah, array $ubah = []): array
    {
        return array_merge([
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => $jumlah,
            'metode' => 'tunai',
            'tanggal_bayar' => '2027-03-09',
        ], $ubah);
    }

    /**
     * Mengunggah bukti transfer sebagai wali.
     *
     * @param  list<Tagihan>  $tagihan
     * @param  array<string, mixed>  $ubah
     */
    private function unggah(Akun $wali, array $tagihan, int $jumlah, array $ubah = []): Pembayaran
    {
        return app(UnggahBuktiPembayaran::class)->handle($wali, array_merge([
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => $jumlah,
            'tanggal_bayar' => '2027-03-09',
            'bank_asal' => 'BRI',
            'akun_kas_id' => $this->bank->id,
        ], $ubah), UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg(800, 600)));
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

    // Pembagian

    public function test_usulan_pembagian_mulai_dari_tagihan_paling_lama_dan_melewati_yang_tak_boleh_dicicil(): void
    {
        $murid = $this->buatMurid();
        $baru = $this->tagihan($murid, 50_000, '2027-04-30', nama: 'Baru');
        $lama = $this->tagihan($murid, 50_000, '2027-01-31', nama: 'Lama');
        $pangkal = $this->tagihan($murid, 300_000, '2027-02-28', cicil: true, nama: 'Pangkal');
        $semua = Tagihan::query()->with(['jenis', 'murid'])->get();

        $this->assertSame([$lama->id => 50_000, $pangkal->id => 100_000], PembagianPembayaran::usulan($semua, 150_000));
        // Kegiatan baru tidak boleh dicicil, jadi dilewati jika uang tinggal Rp30.000.
        $this->assertSame([$lama->id => 50_000, $pangkal->id => 300_000], PembagianPembayaran::usulan($semua, 380_000));
        $this->assertSame([$lama->id => 50_000, $pangkal->id => 300_000, $baru->id => 50_000], PembagianPembayaran::usulan($semua, 400_000));
    }

    public function test_pembayaran_tunai_langsung_sah_dengan_kuitansi_dan_tagihan_dihitung_ulang(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $wali = $this->wali($murid);
        $kegiatan = $this->tagihan($murid);
        $pangkal = $this->tagihan($murid, 300_000, '2027-04-30', cicil: true, nama: 'Uang Pangkal');

        $pembayaran = app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$kegiatan, $pangkal], 150_000));

        $this->assertSame(StatusPembayaran::Sah, $pembayaran->status);
        $this->assertSame('KW-2027-00001', $pembayaran->nomor_kuitansi);
        $this->assertSame(CaraPembayaran::DicatatBendahara, $pembayaran->cara);
        $this->assertSame($this->tunai->id, $pembayaran->akun_kas_id);
        $this->assertSame($this->bendahara->id, $pembayaran->diverifikasi_oleh_id);
        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($kegiatan));
        $this->assertSame(StatusTagihan::Sebagian, $this->statusTagihan($pangkal));
        $this->assertSame(100_000, $pangkal->fresh()->terbayar);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PembayaranCatat->value)->where('subjek_id', $pembayaran->id)->exists());
        Notification::assertSentTo($wali, PembayaranSah::class, fn (PembayaranSah $n, array $saluran): bool => in_array('mail', $saluran, true)
            && str_contains($n->pesan(), 'KW-2027-00001') && str_contains($n->pesan(), 'Outbound Aisyah (Rp50.000)'));
    }

    public function test_nomor_kuitansi_berurutan_dan_mulai_lagi_di_tahun_baru(): void
    {
        $murid = $this->buatMurid();
        $a = $this->tagihan($murid, nama: 'A');
        $b = $this->tagihan($murid, nama: 'B');
        $c = $this->tagihan($murid, nama: 'C');

        $this->assertSame('KW-2027-00001', app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$a], 50_000))->nomor_kuitansi);
        $this->assertSame('KW-2027-00002', app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$b], 50_000))->nomor_kuitansi);

        Carbon::setTestNow('2028-01-02 08:00:00');
        $this->assertSame('KW-2028-00001', app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$c], 50_000))->nomor_kuitansi);
    }

    public function test_pembagian_yang_salah_ditolak(): void
    {
        $murid = $this->buatMurid();
        $kegiatan = $this->tagihan($murid);
        $pangkal = $this->tagihan($murid, 300_000, cicil: true, nama: 'Pangkal');
        $catat = fn (int $jumlah, array $pembagian = []) => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$kegiatan, $pangkal], $jumlah, ['pembagian' => $pembagian]));

        // Melebihi total sisa: tidak ada saldo titipan.
        $this->assertDitolak(fn () => $catat(350_001), 'pembagian');
        // Tagihan tidak boleh dicicil harus dibayar sebesar sisanya.
        $this->assertDitolak(fn () => $catat(60_000, [$kegiatan->id => 20_000, $pangkal->id => 40_000]), 'pembagian');
        // Jumlah bagian tidak sama dengan jumlah bayar.
        $this->assertDitolak(fn () => $catat(100_000, [$kegiatan->id => 50_000, $pangkal->id => 40_000]), 'pembagian');
        // Bagian melebihi sisa.
        $this->assertDitolak(fn () => $catat(350_000, [$kegiatan->id => 0, $pangkal->id => 350_000]), 'pembagian');
        // Usulan tidak dapat membagi Rp30.000 ke kegiatan yang tidak boleh dicicil.
        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$kegiatan], 30_000)), 'pembagian');

        // Pesannya menjelaskan bahwa tagihan itu tidak boleh dicicil dan menyebut jumlah yang harus dibayar.
        try {
            app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$kegiatan], 30_000));
            $this->fail('Pembayaran kurang untuk tagihan tidak boleh dicicil seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('tidak boleh dicicil', $e->errors()['pembagian'][0]);
            $this->assertStringContainsString('Rp', $e->errors()['pembagian'][0]);
        }

        $pembayaran = $catat(90_000, [$kegiatan->id => 50_000, $pangkal->id => 40_000]);
        $this->assertSame(40_000, $pangkal->fresh()->terbayar);
        $this->assertSame(2, $pembayaran->pembagian()->count());
        $this->assertSame(0, Pembayaran::query()->where('id', '<>', $pembayaran->id)->count());
    }

    public function test_spp_dari_ppdb_boleh_dicicil_sedangkan_spp_biasa_tidak(): void
    {
        $murid = $this->buatMurid();
        $pendaftaran = $this->buatPendaftaran($this->buatPeriode($this->buatTahun(2027)), StatusPendaftaran::Diterima);
        $biasa = $this->buatTagihanUji($murid, KodeJenisTagihan::Spp, ['nama' => 'SPP Juli 2027', 'bulan' => '2027-07-01', 'nominal' => 160_000]);
        $ppdb = $this->buatTagihanUji($murid, KodeJenisTagihan::Spp, ['nama' => 'SPP Agustus 2027', 'bulan' => '2027-08-01', 'nominal' => 160_000, 'pendaftaran_id' => $pendaftaran->id]);

        $this->assertFalse($biasa->bolehDicicil());
        $this->assertTrue($ppdb->bolehDicicil());
        app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$ppdb], 60_000));
        $this->assertSame(StatusTagihan::Sebagian, $this->statusTagihan($ppdb));
        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$biasa], 60_000)), 'pembagian');
    }

    public function test_tagihan_lunas_atau_dibatalkan_tidak_dapat_dibayar(): void
    {
        $murid = $this->buatMurid();
        $lunas = $this->tagihan($murid, nama: 'Lunas');
        $this->bayarUji($lunas, 50_000);
        $batal = $this->tagihan($murid, nama: 'Batal');
        app(BatalkanTagihan::class)->handle($this->bendahara, $batal, 'Salah');

        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$lunas], 50_000)), 'tagihan');
        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$batal], 50_000)), 'tagihan');
    }

    public function test_tagihan_dua_anak_satu_wali_boleh_dan_beda_wali_ditolak(): void
    {
        $aisyah = $this->buatMurid();
        $bima = $this->buatMurid();
        $lain = $this->buatMurid();
        $this->wali($aisyah, $bima);
        $this->wali($lain);
        $a = $this->tagihan($aisyah);
        $b = $this->tagihan($bima);
        $c = $this->tagihan($lain);

        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$a, $c], 100_000)), 'tagihan');

        app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$a, $b], 100_000));
        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($a));
        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($b));
    }

    public function test_tanggal_dan_akun_kas_diperiksa(): void
    {
        $tagihan = $this->tagihan($this->buatMurid());

        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$tagihan], 50_000, ['tanggal_bayar' => '2027-03-11'])), 'tanggal_bayar');
        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$tagihan], 50_000, ['tanggal_bayar' => '2026-12-31'])), 'tanggal_bayar');
        // Transfer harus ke rekening bank yang aktif.
        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$tagihan], 50_000, ['metode' => 'transfer', 'akun_kas_id' => $this->tunai->id])), 'akun_kas_id');

        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => null]);
        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$tagihan], 50_000)), 'akun_kas_id');

        $transfer = app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$tagihan], 50_000, ['metode' => 'transfer', 'akun_kas_id' => $this->bank->id, 'bank_asal' => 'BRI']));
        $this->assertSame($this->bank->id, $transfer->akun_kas_id);
        $this->assertSame('BRI', $transfer->bank_asal);
    }

    // Unggah bukti wali

    public function test_wali_mengunggah_bukti_menunggu_verifikasi_dan_bendahara_dikabari_tanpa_email(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $wali = $this->wali($murid);
        $tagihan = $this->tagihan($murid);
        $admin = Akun::query()->whereHas('peran', fn ($q) => $q->where('kode', PeranBawaan::Admin->value))->firstOrFail();

        $pembayaran = $this->unggah($wali, [$tagihan], 50_000);

        $this->assertSame(StatusPembayaran::MenungguVerifikasi, $pembayaran->status);
        $this->assertSame(CaraPembayaran::UnggahWali, $pembayaran->cara);
        $this->assertSame($wali->id, $pembayaran->akun_id);
        $this->assertNull($pembayaran->nomor_kuitansi);
        Storage::disk('local')->assertExists((string) $pembayaran->bukti);
        $this->assertSame(StatusTagihan::BelumDibayar, $this->statusTagihan($tagihan));
        Notification::assertSentTo($this->bendahara, BuktiTransferBaru::class, fn (BuktiTransferBaru $n, array $saluran): bool => $saluran === ['database']);
        Notification::assertNotSentTo($admin, BuktiTransferBaru::class);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PembayaranUnggah->value)->where('akun_id', $wali->id)->exists());
    }

    public function test_wali_tidak_dapat_membayar_tagihan_anak_orang_lain(): void
    {
        $wali = $this->wali($this->buatMurid());
        $tagihanLain = $this->tagihan($this->buatMurid());

        $this->expectException(AuthorizationException::class);
        $this->unggah($wali, [$tagihanLain], 50_000);
    }

    public function test_jumlah_transfer_harus_cukup_untuk_semua_tagihan_yang_dipilih_wali(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $kegiatan = $this->tagihan($murid, 50_000, '2027-01-31');
        $pangkal = $this->tagihan($murid, 300_000, '2027-02-28', cicil: true, nama: 'Pangkal');

        $this->assertDitolak(fn () => $this->unggah($wali, [$kegiatan, $pangkal], 50_000), 'jumlah');
        $this->assertDitolak(fn () => $this->unggah($wali, [$kegiatan], 30_000), 'jumlah');
        $this->assertSame(0, Pembayaran::query()->count());
    }

    public function test_rekening_tujuan_harus_tampil_ke_wali(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $tersembunyi = AkunKas::factory()->bank(tampilKeWali: false)->create();

        $this->assertDitolak(fn () => $this->unggah($wali, [$this->tagihan($murid)], 50_000, ['akun_kas_id' => $tersembunyi->id]), 'akun_kas_id');
        $this->assertSame(0, Pembayaran::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_satu_bukti_menunggu_per_tagihan_tetapi_tagihan_lain_tetap_dapat_dibayar(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $spp = $this->tagihan($murid, nama: 'SPP');
        $rekreasi = $this->tagihan($murid, nama: 'Rekreasi');
        $this->unggah($wali, [$spp], 50_000);

        // Bukti kedua, catat langsung, untuk tagihan yang sama ditolak (spec 3.3 Keputusan 1).
        $this->assertDitolak(fn () => $this->unggah($wali, [$spp], 50_000), 'tagihan');
        $this->assertDitolak(fn () => app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$spp], 50_000)), 'tagihan');

        // Tagihan lain milik anak yang sama tetap dapat diunggah buktinya.
        $this->assertSame(StatusPembayaran::MenungguVerifikasi, $this->unggah($wali, [$rekreasi], 50_000)->status);
    }

    // Verifikasi

    public function test_sahkan_memakai_pembagian_ubahan_dan_mengabari_wali(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $kegiatan = $this->tagihan($murid, 50_000, '2027-01-31');
        $pangkal = $this->tagihan($murid, 300_000, '2027-02-28', cicil: true, nama: 'Pangkal');
        $pembayaran = $this->unggah($wali, [$kegiatan, $pangkal], 100_000);
        $this->assertSame([$kegiatan->id => 50_000, $pangkal->id => 50_000], $pembayaran->pembagian->pluck('jumlah', 'tagihan_id')->all());

        // Bagian 0 berarti tagihan itu tidak ikut dibayar.
        $sah = app(SahkanPembayaran::class)->handle($this->bendahara, $pembayaran, [$kegiatan->id => 0, $pangkal->id => 100_000]);

        $this->assertSame(StatusPembayaran::Sah, $sah->status);
        $this->assertSame('KW-2027-00001', $sah->nomor_kuitansi);
        $this->assertSame($this->bendahara->id, $sah->diverifikasi_oleh_id);
        $this->assertSame([$pangkal->id => 100_000], $sah->pembagian()->pluck('jumlah', 'tagihan_id')->all());
        $this->assertSame(StatusTagihan::BelumDibayar, $this->statusTagihan($kegiatan));
        $this->assertSame(StatusTagihan::Sebagian, $this->statusTagihan($pangkal));
        Notification::assertSentTo($wali, PembayaranSah::class);

        // Sudah diproses: tidak dapat disahkan atau ditolak lagi.
        $this->assertDitolak(fn () => app(SahkanPembayaran::class)->handle($this->bendahara, $pembayaran), 'pembagian');
        $this->assertDitolak(fn () => app(TolakPembayaran::class)->handle($this->bendahara, $pembayaran, 'Lagi'), 'alasan');
    }

    public function test_sahkan_ditolak_jika_sisa_tagihan_sudah_berubah(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $pangkal = $this->tagihan($murid, 100_000, cicil: true, nama: 'Pangkal');
        $pembayaran = $this->unggah($wali, [$pangkal], 80_000);
        // Pembayaran lain yang masuk lebih dulu (misalnya dicatat sebelum bukti ini diunggah).
        $this->bayarUji($pangkal, 50_000);

        $this->assertDitolak(fn () => app(SahkanPembayaran::class)->handle($this->bendahara, $pembayaran), 'pembagian');
        $this->assertSame(StatusPembayaran::MenungguVerifikasi, $pembayaran->fresh()->status);
    }

    public function test_tolak_wajib_alasan_dan_mengabari_wali_lalu_bukti_baru_boleh_diunggah(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $tagihan = $this->tagihan($murid);
        $pembayaran = $this->unggah($wali, [$tagihan], 50_000);

        $this->assertDitolak(fn () => app(TolakPembayaran::class)->handle($this->bendahara, $pembayaran, ' '), 'alasan');
        $ditolak = app(TolakPembayaran::class)->handle($this->bendahara, $pembayaran, 'Tidak ada di mutasi.');

        $this->assertSame(StatusPembayaran::Ditolak, $ditolak->status);
        $this->assertSame(StatusTagihan::BelumDibayar, $this->statusTagihan($tagihan));
        Notification::assertSentTo($wali, PembayaranDitolak::class, fn (PembayaranDitolak $n, array $saluran): bool => in_array('mail', $saluran, true)
            && str_contains($n->pesan(), 'Tidak ada di mutasi.'));
        $this->assertSame(StatusPembayaran::MenungguVerifikasi, $this->unggah($wali, [$tagihan], 50_000)->status);
    }

    // Pembatalan

    public function test_pembatalan_menghitung_ulang_tagihan_dan_membuka_pembatalan_tagihan(): void
    {
        $tagihan = $this->tagihan($this->buatMurid());
        $pembayaran = app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$tagihan], 50_000));

        $this->assertDitolak(fn () => app(BatalkanTagihan::class)->handle($this->bendahara, $tagihan, 'Salah'), 'alasan');
        $this->assertDitolak(fn () => app(BatalkanPembayaran::class)->handle($this->bendahara, $pembayaran, ''), 'alasan');

        $batal = app(BatalkanPembayaran::class)->handle($this->bendahara, $pembayaran, 'Salah murid');

        $this->assertSame(StatusPembayaran::Dibatalkan, $batal->status);
        $this->assertSame('KW-2027-00001', $batal->nomor_kuitansi);
        $this->assertSame($this->bendahara->id, $batal->dibatalkan_oleh_id);
        $this->assertSame(StatusTagihan::BelumDibayar, $this->statusTagihan($tagihan));
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PembayaranBatal->value)->exists());
        $this->assertDitolak(fn () => app(BatalkanPembayaran::class)->handle($this->bendahara, $pembayaran, 'Lagi'), 'alasan');
        app(BatalkanTagihan::class)->handle($this->bendahara, $tagihan, 'Salah');
        $this->assertSame(StatusTagihan::Dibatalkan, $this->statusTagihan($tagihan));
    }

    public function test_menunggu_dan_ditolak_tidak_dapat_dibatalkan(): void
    {
        $murid = $this->buatMurid();
        $pembayaran = $this->unggah($this->wali($murid), [$this->tagihan($murid)], 50_000);

        $this->assertDitolak(fn () => app(BatalkanPembayaran::class)->handle($this->bendahara, $pembayaran, 'Salah'), 'alasan');
    }

    // Pengembalian

    public function test_pengembalian_mengurangi_terbayar_dan_pembatalannya_mengembalikan(): void
    {
        $pangkal = $this->tagihan($this->buatMurid(), 300_000, cicil: true, nama: 'Pangkal');
        $pembayaran = app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$pangkal], 300_000));
        $data = ['tagihan_id' => $pangkal->id, 'jumlah' => 200_000, 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu Aisyah', 'alasan' => 'Mundur'];

        $this->assertDitolak(fn () => app(CatatPengembalian::class)->handle($this->bendahara, [...$data, 'jumlah' => 300_001]), 'jumlah');
        $pengembalian = app(CatatPengembalian::class)->handle($this->bendahara, $data);

        $this->assertSame(100_000, $pangkal->fresh()->terbayar);
        $this->assertSame(StatusTagihan::Sebagian, $this->statusTagihan($pangkal));
        // Pembayaran yang uangnya sudah dikembalikan tidak dapat dibatalkan.
        $this->assertDitolak(fn () => app(BatalkanPembayaran::class)->handle($this->bendahara, $pembayaran, 'Salah'), 'alasan');

        app(BatalkanPengembalian::class)->handle($this->bendahara, $pengembalian, 'Salah catat');
        $this->assertSame(300_000, $pangkal->fresh()->terbayar);
        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($pangkal));
        $this->assertDitolak(fn () => app(BatalkanPengembalian::class)->handle($this->bendahara, $pengembalian, 'Lagi'), 'alasan');
    }

    public function test_pembatalan_pengembalian_ditolak_jika_terbayar_melebihi_nominal(): void
    {
        $pangkal = $this->tagihan($this->buatMurid(), 300_000, cicil: true, nama: 'Pangkal');
        app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$pangkal], 300_000));
        $pengembalian = app(CatatPengembalian::class)->handle($this->bendahara, ['tagihan_id' => $pangkal->id, 'jumlah' => 100_000, 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu', 'alasan' => 'Lebih bayar']);
        app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$pangkal], 100_000));

        $this->assertDitolak(fn () => app(BatalkanPengembalian::class)->handle($this->bendahara, $pengembalian, 'Salah'), 'alasan');
    }

    // Syarat wali

    public function test_syarat_wali_terpenuhi_sejak_pembayaran_yang_melunasi_sah(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $tagihan = $this->tagihan($murid);
        Carbon::setTestNow('2027-03-10 09:00:00');
        app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$tagihan], 50_000));
        Carbon::setTestNow('2027-04-20 09:00:00');
        $tagihan->touch();

        $this->assertSame('2027-03-10', app(SyaratKeuanganWaliKeuangan::class)->terpenuhiSejak($wali)?->toDateString());
    }

    public function test_syarat_wali_terpenuhi_sejak_pembatalan_pengembalian_yang_melunasi_lagi(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $pangkal = $this->tagihan($murid, 300_000, cicil: true, nama: 'Pangkal');
        app(CatatPembayaran::class)->handle($this->bendahara, $this->isian([$pangkal], 300_000));
        $pengembalian = app(CatatPengembalian::class)->handle($this->bendahara, ['tagihan_id' => $pangkal->id, 'jumlah' => 100_000, 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu', 'alasan' => 'Salah']);
        $selamaSebagian = app(SyaratKeuanganWaliKeuangan::class)->terpenuhiSejak($wali);

        Carbon::setTestNow('2027-04-05 09:00:00');
        app(BatalkanPengembalian::class)->handle($this->bendahara, $pengembalian, 'Salah catat');

        $this->assertNull($selamaSebagian);
        $this->assertSame('2027-04-05', app(SyaratKeuanganWaliKeuangan::class)->terpenuhiSejak($wali)?->toDateString());
    }

    // Izin

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function peranDitolak(): array
    {
        return [
            'Kepala RA' => [PeranBawaan::KepalaRa],
            'Operator' => [PeranBawaan::Operator],
            'Guru' => [PeranBawaan::Guru],
            'Wali' => [PeranBawaan::Wali],
        ];
    }

    #[DataProvider('peranDitolak')]
    public function test_selain_bendahara_dan_admin_tidak_dapat_mencatat_memverifikasi_atau_membatalkan(PeranBawaan $peran): void
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $murid = $this->buatMurid();
        $tagihan = $this->tagihan($murid);
        $menunggu = $this->unggah($this->wali($murid), [$tagihan], 50_000);
        $sah = $this->bayarUji($this->tagihan($murid, nama: 'Lain'), 50_000);

        foreach ([
            fn () => app(CatatPembayaran::class)->handle($akun, $this->isian([$tagihan], 50_000)),
            fn () => app(SahkanPembayaran::class)->handle($akun, $menunggu),
            fn () => app(TolakPembayaran::class)->handle($akun, $menunggu, 'x'),
            fn () => app(BatalkanPembayaran::class)->handle($akun, $sah, 'x'),
            fn () => app(CatatPengembalian::class)->handle($akun, ['tagihan_id' => $tagihan->id, 'jumlah' => 1, 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'penerima' => 'x', 'alasan' => 'x']),
        ] as $kerja) {
            try {
                $kerja();
                $this->fail("{$peran->value} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_admin_boleh_dan_pemegang_catat_saja_tidak_dapat_memverifikasi(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $murid = $this->buatMurid();
        $tagihan = $this->tagihan($murid);
        $menunggu = $this->unggah($this->wali($murid), [$tagihan], 50_000);
        $peran = Peran::query()->create(['nama' => 'Kasir', 'dikunci' => false]);
        DB::table('peran_izin')->insert(['peran_id' => $peran->id, 'izin' => 'pembayaran.catat']);
        $kasir = Akun::factory()->create();
        $kasir->peran()->attach($peran->id);

        $this->expectException(AuthorizationException::class);
        try {
            app(SahkanPembayaran::class)->handle($kasir, $menunggu);
        } finally {
            $this->assertSame(StatusPembayaran::Sah, app(SahkanPembayaran::class)->handle($admin, $menunggu)->status);
        }
    }

    // Berkas bukti

    public function test_bukti_terbuka_bagi_wali_itu_dan_bendahara_saja(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $pembayaran = $this->unggah($wali, [$this->tagihan($murid)], 50_000);
        $alamat = "/berkas/bukti-transfer/{$pembayaran->slug}";

        $this->actingAs($wali)->get($alamat)->assertOk();
        $this->actingAs($this->bendahara)->get($alamat)->assertOk();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create())->get($alamat)->assertOk();
        $this->actingAs($this->wali($this->buatMurid()))->get($alamat)->assertForbidden();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create())->get($alamat)->assertForbidden();
    }
}
