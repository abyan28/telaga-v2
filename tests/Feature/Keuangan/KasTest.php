<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\AturAktifAkunKas;
use App\Actions\Keuangan\AturAktifKategoriKas;
use App\Actions\Keuangan\BatalkanPembayaran;
use App\Actions\Keuangan\BatalkanPengembalian;
use App\Actions\Keuangan\BatalkanTransaksiKas;
use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\CatatPengembalian;
use App\Actions\Keuangan\HapusAkunKas;
use App\Actions\Keuangan\HapusJenisTagihan;
use App\Actions\Keuangan\HapusKategoriKas;
use App\Actions\Keuangan\PindahDana;
use App\Actions\Keuangan\SahkanPembayaran;
use App\Actions\Keuangan\SimpanAkunKas;
use App\Actions\Keuangan\SimpanJenisTagihan;
use App\Actions\Keuangan\SimpanKategoriKas;
use App\Actions\Keuangan\TolakPembayaran;
use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Keuangan\TutupBuku;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Keuangan\BukuKas;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Kas: buku besar, saldo, catatan manual, pindah dana, pembatalan, baris otomatis dari pembayaran dan pengembalian,
 * akun kas, kategori, dan izin (alur 7, spec 3.5).
 */
class KasTest extends TestCase
{
    use DataMuridUji;
    use DataTagihanUji;
    use GambarUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private AkunKas $tunai;

    private AkunKas $bank;

    private KategoriKas $infak;

    private KategoriKas $atk;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 100_000]);
        $this->bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah', 'saldo_awal' => 1_000_000]);
        $this->infak = KategoriKas::query()->create(['nama' => 'Infak', 'arah' => ArahKategori::Masuk]);
        $this->atk = KategoriKas::query()->create(['nama' => 'ATK', 'arah' => ArahKategori::Keluar]);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => $this->tunai->id]);
    }

    private function saldo(AkunKas $akun): int
    {
        return app(BukuKas::class)->saldo($akun);
    }

    /**
     * Mencatat uang masuk atau keluar manual.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function catat(string $jenis, int $nominal, array $ubah = [], ?UploadedFile $nota = null): TransaksiKas
    {
        return app(CatatKas::class)->handle($this->bendahara, array_merge([
            'jenis' => $jenis,
            'tanggal' => '2027-03-09',
            'akun_kas_id' => $this->tunai->id,
            'kategori_kas_id' => $jenis === 'masuk' ? $this->infak->id : $this->atk->id,
            'nominal' => $nominal,
            'keterangan' => 'Uji',
        ], $ubah), $nota);
    }

    private function tutup(string $bulan): void
    {
        TutupBuku::query()->create(['bulan' => $bulan, 'ditutup_oleh_id' => $this->bendahara->id, 'ditutup_pada' => now()]);
    }

    /**
     * Pembayaran tunai Sah lewat action.
     *
     * @param  list<Tagihan>  $tagihan
     * @param  array<string, mixed>  $ubah
     */
    private function bayar(array $tagihan, int $jumlah, array $ubah = []): Pembayaran
    {
        return app(CatatPembayaran::class)->handle($this->bendahara, array_merge([
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => $jumlah,
            'metode' => 'tunai',
            'tanggal_bayar' => '2027-03-09',
        ], $ubah));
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

    private function wali(Murid $murid): Akun
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($murid->id);

        return $wali;
    }

    // Saldo

    public function test_saldo_setiap_akun_sama_dengan_saldo_awal_ditambah_buku_besar(): void
    {
        $murid = $this->buatMurid();
        $spp = $this->buatTagihanUji($murid, KodeJenisTagihan::Spp, ['nama' => 'SPP Maret 2027', 'bulan' => '2027-03-01', 'nominal' => 160_000]);
        $pangkal = $this->buatTagihanUji($murid, KodeJenisTagihan::UangPangkal, ['nama' => 'Uang Pangkal', 'nominal' => 500_000]);

        $this->catat('masuk', 50_000);
        $keluar = $this->catat('keluar', 30_000);
        app(PindahDana::class)->handle($this->bendahara, ['tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'akun_kas_tujuan_id' => $this->bank->id, 'nominal' => 70_000]);
        $pembayaran = $this->bayar([$spp, $pangkal], 360_000, ['metode' => 'transfer', 'akun_kas_id' => $this->bank->id]);
        app(CatatPengembalian::class)->handle($this->bendahara, ['tagihan_id' => $pangkal->id, 'jumlah' => 100_000, 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->bank->id, 'penerima' => 'Ibu', 'alasan' => 'Lebih bayar']);
        app(BatalkanTransaksiKas::class)->handle($this->bendahara, $keluar, 'Salah ketik');
        $this->bayar([$this->buatTagihanUji($murid)], 50_000);

        // Tunai: 100.000 + 50.000 − 30.000 − 70.000 + 30.000 (pembalik) + 50.000 = 130.000.
        $this->assertSame(130_000, $this->saldo($this->tunai));
        // Bank: 1.000.000 + 70.000 + 360.000 − 100.000 = 1.330.000.
        $this->assertSame(1_330_000, $this->saldo($this->bank));
        // Saldo sampai tanggal tertentu tidak memuat baris sesudahnya.
        $this->assertSame(1_430_000, app(BukuKas::class)->saldo($this->bank, Carbon::parse('2027-03-09')));
        $this->assertSame(2, TransaksiKas::query()->where('pembayaran_id', $pembayaran->id)->count());
    }

    // Pembayaran

    public function test_pembayaran_sah_menjadi_satu_uang_masuk_per_jenis_dengan_kategori_otomatis(): void
    {
        $murid = $this->buatMurid();
        $spp = $this->buatTagihanUji($murid, KodeJenisTagihan::Spp, ['nama' => 'SPP Maret 2027', 'bulan' => '2027-03-01', 'nominal' => 160_000]);
        $kegiatanA = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Outbound']);
        $kegiatanB = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Manasik']);

        $pembayaran = $this->bayar([$spp, $kegiatanA, $kegiatanB], 260_000);

        $baris = TransaksiKas::query()->where('pembayaran_id', $pembayaran->id)->with('kategori.jenisTagihan')->orderBy('nominal')->get();
        $this->assertSame([100_000, 160_000], $baris->pluck('nominal')->all());
        $this->assertSame(['Biaya Kegiatan', 'SPP'], $baris->map(fn (TransaksiKas $b): string => (string) $b->kategori?->jenisTagihan?->nama)->sort()->values()->all());
        $this->assertTrue($baris->every(fn (TransaksiKas $b): bool => $b->jenis === JenisTransaksiKas::Masuk && $b->akun_kas_id === $this->tunai->id && $b->tanggal->toDateString() === '2027-03-09'));
        $this->assertSame(360_000, $this->saldo($this->tunai));
    }

    public function test_tanggal_bayar_di_bulan_yang_ditutup_memakai_tanggal_sah(): void
    {
        $this->tutup('2027-02-01');
        $tagihan = $this->buatTagihanUji($this->buatMurid());

        $pembayaran = $this->bayar([$tagihan], 50_000, ['tanggal_bayar' => '2027-02-25']);

        $this->assertSame('2027-03-10', TransaksiKas::query()->where('pembayaran_id', $pembayaran->id)->sole()->tanggal->toDateString());
    }

    public function test_menunggu_dan_ditolak_tidak_membuat_baris_lalu_sahkan_membuatnya(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $tagihan = $this->buatTagihanUji($murid);
        $unggah = fn (): Pembayaran => app(UnggahBuktiPembayaran::class)->handle($wali, [
            'tagihan' => [$tagihan->id], 'jumlah' => 50_000, 'tanggal_bayar' => '2027-03-09', 'bank_asal' => 'BRI', 'akun_kas_id' => $this->bank->id,
        ], UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg()));

        $ditolak = $unggah();
        app(TolakPembayaran::class)->handle($this->bendahara, $ditolak, 'Tidak ada');
        $menunggu = $unggah();
        $this->assertSame(0, TransaksiKas::query()->count());

        app(SahkanPembayaran::class)->handle($this->bendahara, $menunggu);
        $this->assertSame($this->bank->id, TransaksiKas::query()->where('pembayaran_id', $menunggu->id)->sole()->akun_kas_id);
        $this->assertSame(1_050_000, $this->saldo($this->bank));
    }

    public function test_pembatalan_pembayaran_membuat_baris_pembalik_dengan_tanggal_menurut_tutup_buku(): void
    {
        $murid = $this->buatMurid();
        $a = $this->bayar([$this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'A'])], 50_000);
        $b = $this->bayar([$this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'B'])], 50_000, ['tanggal_bayar' => '2027-02-20']);
        $this->tutup('2027-02-01');

        app(BatalkanPembayaran::class)->handle($this->bendahara, $a, 'Salah murid');
        app(BatalkanPembayaran::class)->handle($this->bendahara, $b, 'Salah murid');

        $pembalikA = TransaksiKas::query()->where('pembayaran_id', $a->id)->whereNotNull('membatalkan_id')->sole();
        $pembalikB = TransaksiKas::query()->where('pembayaran_id', $b->id)->whereNotNull('membatalkan_id')->sole();
        $this->assertSame('2027-03-09', $pembalikA->tanggal->toDateString());
        $this->assertSame('2027-03-10', $pembalikB->tanggal->toDateString());
        $this->assertSame('Salah murid', $pembalikA->keterangan);
        $this->assertSame(100_000, $this->saldo($this->tunai));
    }

    public function test_pembatalan_pembayaran_ditolak_jika_uangnya_sudah_terpakai(): void
    {
        $pembayaran = $this->bayar([$this->buatTagihanUji($this->buatMurid())], 50_000);
        $this->catat('keluar', 150_000);

        $this->assertDitolak(fn () => app(BatalkanPembayaran::class)->handle($this->bendahara, $pembayaran, 'Salah'), 'alasan');
        $this->assertSame(0, $this->saldo($this->tunai));
    }

    // Pengembalian

    public function test_pengembalian_menjadi_uang_keluar_berkategori_pengembalian_dan_pembatalannya_membalik(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid(), KodeJenisTagihan::UangPangkal, ['nama' => 'Uang Pangkal', 'nominal' => 300_000]);
        $this->bayar([$tagihan], 300_000);
        $data = ['tagihan_id' => $tagihan->id, 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu', 'alasan' => 'Mundur'];

        // Uang keluar dari akun yang saldonya tidak cukup ditolak (Keputusan 2).
        $this->assertDitolak(fn () => app(CatatPengembalian::class)->handle($this->bendahara, [...$data, 'jumlah' => 200_000, 'akun_kas_id' => AkunKas::factory()->create(['nama' => 'Kas Kecil'])->id]), 'jumlah');
        $pengembalian = app(CatatPengembalian::class)->handle($this->bendahara, [...$data, 'jumlah' => 200_000]);

        $keluar = TransaksiKas::query()->where('pengembalian_id', $pengembalian->id)->with('kategori')->sole();
        $this->assertSame(JenisTransaksiKas::Keluar, $keluar->jenis);
        $this->assertSame(KategoriKas::KODE_PENGEMBALIAN, $keluar->kategori?->kode);
        $this->assertSame('Pengembalian Uang', $keluar->kategori->nama);
        $this->assertSame(200_000, $this->saldo($this->tunai));

        app(BatalkanPengembalian::class)->handle($this->bendahara, $pengembalian, 'Salah catat');
        $this->assertSame(2, TransaksiKas::query()->where('pengembalian_id', $pengembalian->id)->count());
        $this->assertSame(400_000, $this->saldo($this->tunai));
    }

    // Catatan manual

    public function test_catatan_manual_tersimpan_dengan_nota_yang_hanya_terbuka_bagi_pemegang_izin_kas(): void
    {
        $baris = $this->catat('keluar', 25_000, [], UploadedFile::fake()->createWithContent('nota.jpg', $this->jpeg()));

        $this->assertSame(75_000, $this->saldo($this->tunai));
        Storage::disk('local')->assertExists((string) $baris->nota);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::KasCatat->value)->where('subjek_id', $baris->id)->exists());

        $alamat = "/berkas/nota-kas/{$baris->id}";
        $this->actingAs($this->bendahara)->get($alamat)->assertOk();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create())->get($alamat)->assertOk();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create())->get($alamat)->assertForbidden();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())->get($alamat)->assertForbidden();
    }

    public function test_catatan_manual_yang_salah_ditolak(): void
    {
        $spp = KategoriKas::untukJenis(JenisTagihan::berkode(KodeJenisTagihan::Spp));

        // Kategori otomatis tidak dapat dipilih.
        $this->assertDitolak(fn () => $this->catat('masuk', 10_000, ['kategori_kas_id' => $spp->id]), 'kategori_kas_id');
        $this->assertDitolak(fn () => $this->catat('keluar', 10_000, ['kategori_kas_id' => KategoriKas::pengembalian()->id]), 'kategori_kas_id');
        // Arah kategori harus sama dengan jenisnya.
        $this->assertDitolak(fn () => $this->catat('keluar', 10_000, ['kategori_kas_id' => $this->infak->id]), 'kategori_kas_id');
        // Kategori nonaktif tidak dapat dipilih.
        app(AturAktifKategoriKas::class)->handle($this->bendahara, $this->atk, false);
        $this->assertDitolak(fn () => $this->catat('keluar', 10_000), 'kategori_kas_id');
        app(AturAktifKategoriKas::class)->handle($this->bendahara, $this->atk, true);
        // Tanggal setelah hari ini, sebelum saldo awal akun, atau di bulan yang ditutup.
        $this->assertDitolak(fn () => $this->catat('keluar', 10_000, ['tanggal' => '2027-03-11']), 'tanggal');
        $this->assertDitolak(fn () => $this->catat('keluar', 10_000, ['tanggal' => '2026-12-31']), 'tanggal');
        $this->tutup('2027-02-01');
        $this->assertDitolak(fn () => $this->catat('keluar', 10_000, ['tanggal' => '2027-02-15']), 'tanggal');
        // Saldo akun tidak boleh kurang dari nol (Keputusan 2).
        $this->assertDitolak(fn () => $this->catat('keluar', 100_001), 'nominal');
        // Akun nonaktif.
        $kosong = AkunKas::factory()->create(['nama' => 'Kas Lama', 'aktif' => false]);
        $this->assertDitolak(fn () => $this->catat('masuk', 10_000, ['akun_kas_id' => $kosong->id]), 'akun_kas_id');

        $this->assertSame(0, TransaksiKas::query()->count());
        $this->catat('keluar', 100_000);
        $this->assertSame(0, $this->saldo($this->tunai));
    }

    public function test_pindah_dana_mengurangi_asal_dan_menambah_tujuan_tanpa_saldo_minus(): void
    {
        $data = ['tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'akun_kas_tujuan_id' => $this->bank->id, 'nominal' => 40_000];

        $this->assertDitolak(fn () => app(PindahDana::class)->handle($this->bendahara, [...$data, 'akun_kas_tujuan_id' => $this->tunai->id]), 'akun_kas_tujuan_id');
        $this->assertDitolak(fn () => app(PindahDana::class)->handle($this->bendahara, [...$data, 'nominal' => 100_001]), 'nominal');

        $pindah = app(PindahDana::class)->handle($this->bendahara, $data);
        $this->assertSame(60_000, $this->saldo($this->tunai));
        $this->assertSame(1_040_000, $this->saldo($this->bank));
        $this->assertNull($pindah->kategori_kas_id);

        // Pembalik pindah dana mengurangi akun tujuan, jadi ditolak jika uangnya sudah keluar dari sana.
        $this->catat('keluar', 1_040_000, ['akun_kas_id' => $this->bank->id]);
        $this->assertDitolak(fn () => app(BatalkanTransaksiKas::class)->handle($this->bendahara, $pindah, 'Salah'), 'alasan');
    }

    // Pembatalan

    public function test_pembatalan_catatan_manual_dan_batasnya(): void
    {
        $baris = $this->catat('keluar', 30_000, ['tanggal' => '2027-02-10']);
        $pembayaran = $this->bayar([$this->buatTagihanUji($this->buatMurid())], 50_000);
        $otomatis = TransaksiKas::query()->where('pembayaran_id', $pembayaran->id)->sole();
        $this->tutup('2027-02-01');

        $this->assertDitolak(fn () => app(BatalkanTransaksiKas::class)->handle($this->bendahara, $baris, ' '), 'alasan');
        $this->assertDitolak(fn () => app(BatalkanTransaksiKas::class)->handle($this->bendahara, $otomatis, 'Salah'), 'alasan');

        $pembalik = app(BatalkanTransaksiKas::class)->handle($this->bendahara, $baris, 'Salah nominal');

        // Bulan asal sudah ditutup, jadi pembalik bertanggal hari ini.
        $this->assertSame('2027-03-10', $pembalik->tanggal->toDateString());
        $this->assertSame($baris->id, $pembalik->membatalkan_id);
        $this->assertSame(150_000, $this->saldo($this->tunai));
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::KasBatal->value)->exists());
        $this->assertDitolak(fn () => app(BatalkanTransaksiKas::class)->handle($this->bendahara, $baris, 'Lagi'), 'alasan');
        $this->assertDitolak(fn () => app(BatalkanTransaksiKas::class)->handle($this->bendahara, $pembalik, 'Lagi'), 'alasan');
    }

    public function test_baris_buku_besar_tidak_dapat_diubah_atau_dihapus_lewat_model(): void
    {
        $baris = $this->catat('masuk', 10_000);

        try {
            $baris->update(['nominal' => 1]);
            $this->fail('Baris seharusnya tidak dapat diubah.');
        } catch (LogicException) {
            $this->assertSame(10_000, $baris->fresh()?->nominal);
        }

        $this->expectException(LogicException::class);
        $baris->delete();
    }

    // Akun kas

    public function test_akun_kas_baru_dan_aturannya(): void
    {
        $simpan = fn (array $data, ?AkunKas $akun = null): AkunKas => app(SimpanAkunKas::class)->handle($this->bendahara, array_merge([
            'nama' => 'Kas Kecil', 'jenis' => 'tunai', 'saldo_awal' => 0, 'tanggal_saldo_awal' => '2027-03-01',
        ], $data), $akun);

        $this->assertDitolak(fn () => $simpan(['jenis' => 'bank']), 'nomor_rekening');
        $this->assertDitolak(fn () => $simpan(['tampil_ke_wali' => true]), 'tampil_ke_wali');
        $this->assertDitolak(fn () => $simpan(['tanggal_saldo_awal' => '2026-12-01']), 'tanggal_saldo_awal');
        $this->assertDitolak(fn () => $simpan(['nama' => 'Kas Tunai']), 'nama');

        $bank = $simpan(['nama' => 'BRI', 'jenis' => 'bank', 'nama_bank' => 'BRI', 'nomor_rekening' => '0123-01', 'atas_nama' => 'RA Contoh', 'tampil_ke_wali' => true]);
        $this->assertTrue($bank->tampil_ke_wali);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::AkunKasSimpan->value)->where('subjek_id', $bank->id)->exists());

        // Ganti nama tetap boleh setelah dipakai, saldo awal tidak.
        $this->catat('masuk', 5_000, ['akun_kas_id' => $bank->id]);
        $data = ['nama' => 'BRI Sekolah', 'jenis' => 'bank', 'nama_bank' => 'BRI', 'nomor_rekening' => '0123-01', 'atas_nama' => 'RA Contoh'];
        $this->assertSame('BRI Sekolah', $simpan($data, $bank)->nama);
        $this->assertDitolak(fn () => $simpan([...$data, 'saldo_awal' => 10], $bank), 'saldo_awal');
    }

    public function test_mengubah_nama_akun_paling_awal_tidak_ditolak_walau_ada_akun_yang_lebih_lambat(): void
    {
        // Cacat 180: akun paling awal dibandingkan dengan akun lain yang lebih lambat, sehingga ganti nama pun ditolak.
        $this->tunai->update(['tanggal_saldo_awal' => '2027-01-01']);
        $this->bank->update(['tanggal_saldo_awal' => '2027-03-01']);

        $ubah = app(SimpanAkunKas::class)->handle($this->bendahara, [
            'nama' => 'Kas Tunai Utama', 'jenis' => 'tunai', 'saldo_awal' => 100_000, 'tanggal_saldo_awal' => '2027-01-01',
        ], $this->tunai);

        $this->assertSame('Kas Tunai Utama', $ubah->nama);
        $this->assertSame('2027-01-01', $ubah->tanggal_saldo_awal->toDateString());
    }

    public function test_tanggal_akun_kas_diperiksa_saat_berubah_menurut_semua_akun(): void
    {
        $this->tunai->update(['tanggal_saldo_awal' => '2027-01-01']);
        $this->bank->update(['tanggal_saldo_awal' => '2027-03-01']);
        $baru = fn (string $tanggal): AkunKas => app(SimpanAkunKas::class)->handle($this->bendahara, [
            'nama' => 'Kas Kecil', 'jenis' => 'tunai', 'saldo_awal' => 0, 'tanggal_saldo_awal' => $tanggal,
        ]);

        // Akun berikutnya: dari tanggal mulai pembukuan (akun paling awal, bukan akun yang paling lambat) sampai hari ini.
        $this->assertDitolak(fn () => $baru('2026-12-31'), 'tanggal_saldo_awal');
        $this->assertDitolak(fn () => $baru('2027-03-11'), 'tanggal_saldo_awal');
        $kecil = $baru('2027-02-15');
        $this->assertSame('2027-02-15', $kecil->tanggal_saldo_awal->toDateString());

        // Akun paling awal menentukan tanggal mulai: tanggal 1, dan tidak melewati akun lain.
        $simpanTunai = fn (string $tanggal): AkunKas => app(SimpanAkunKas::class)->handle($this->bendahara, [
            'nama' => 'Kas Tunai', 'jenis' => 'tunai', 'saldo_awal' => 100_000, 'tanggal_saldo_awal' => $tanggal,
        ], $this->tunai);
        $this->assertDitolak(fn () => $simpanTunai('2027-01-05'), 'tanggal_saldo_awal');
        $this->assertDitolak(fn () => $simpanTunai('2027-02-16'), 'tanggal_saldo_awal');
        $this->assertSame('2026-12-01', $simpanTunai('2026-12-01')->tanggal_saldo_awal->toDateString());
    }

    public function test_akun_pertama_memakai_tanggal_satu(): void
    {
        TransaksiKas::query()->toBase()->delete();
        AkunKas::query()->toBase()->delete();
        $data = ['nama' => 'Kas Tunai Baru', 'jenis' => 'tunai', 'saldo_awal' => 0];

        $this->assertDitolak(fn () => app(SimpanAkunKas::class)->handle($this->bendahara, [...$data, 'tanggal_saldo_awal' => '2027-01-05']), 'tanggal_saldo_awal');
        $this->assertSame('2027-01-01', app(SimpanAkunKas::class)->handle($this->bendahara, [...$data, 'tanggal_saldo_awal' => '2027-01-01'])->tanggal_saldo_awal->toDateString());
    }

    public function test_nonaktif_dan_hapus_akun_kas(): void
    {
        $kosong = AkunKas::factory()->create(['nama' => 'Kas Kecil']);

        // Saldo bukan nol, atau akun bawaan di pengaturan, tidak dapat dinonaktifkan.
        $this->assertDitolak(fn () => app(AturAktifAkunKas::class)->handle($this->bendahara, $this->bank, false), 'aktif');
        app(PindahDana::class)->handle($this->bendahara, ['tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'akun_kas_tujuan_id' => $this->bank->id, 'nominal' => 100_000]);
        $this->assertDitolak(fn () => app(AturAktifAkunKas::class)->handle($this->bendahara, $this->tunai, false), 'aktif');

        $this->assertFalse(app(AturAktifAkunKas::class)->handle($this->bendahara, $kosong, false)->aktif);
        $this->assertTrue(app(AturAktifAkunKas::class)->handle($this->bendahara, $kosong, true)->aktif);

        // Akun yang sudah dipakai tidak dapat dihapus, yang belum boleh.
        $this->assertDitolak(fn () => app(HapusAkunKas::class)->handle($this->bendahara, $this->bank), 'akun');
        app(HapusAkunKas::class)->handle($this->bendahara, $kosong);
        $this->assertNull(AkunKas::query()->find($kosong->id));
    }

    public function test_akun_bawaan_di_pengaturan_harus_aktif_dan_tunai_untuk_pembayaran_tunai(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $nonaktif = AkunKas::factory()->create(['nama' => 'Kas Lama', 'aktif' => false]);

        $this->assertDitolak(fn () => app(SimpanPengaturan::class)->handle($admin, ['akun_kas_tunai_bawaan_id' => $this->bank->id]), 'akun_kas_tunai_bawaan_id');
        $this->assertDitolak(fn () => app(SimpanPengaturan::class)->handle($admin, ['akun_kas_tabungan_bawaan_id' => $nonaktif->id]), 'akun_kas_tabungan_bawaan_id');
        app(SimpanPengaturan::class)->handle($admin, ['akun_kas_tabungan_bawaan_id' => $this->bank->id]);
        $this->assertDitolak(fn () => app(AturAktifAkunKas::class)->handle($this->bendahara, $this->bank, false), 'aktif');
    }

    // Kategori

    public function test_jenis_tagihan_baru_mendapat_kategori_yang_namanya_ikut_dan_terhapus_bersama(): void
    {
        $jenis = app(SimpanJenisTagihan::class)->handle($this->bendahara, ['nama' => 'Seragam', 'sifat' => 'sekali']);
        $kategori = KategoriKas::query()->where('jenis_tagihan_id', $jenis->id)->sole();
        $this->assertSame('Seragam', $kategori->nama);
        $this->assertSame(ArahKategori::Masuk, $kategori->arah);

        app(SimpanJenisTagihan::class)->handle($this->bendahara, ['nama' => 'Seragam Batik', 'sifat' => 'sekali'], $jenis);
        $this->assertSame('Seragam Batik', $kategori->fresh()?->nama);

        // Nama yang sudah dipakai kategori masuk manual ditolak, karena nama kategori unik per arah.
        $this->assertDitolak(fn () => app(SimpanJenisTagihan::class)->handle($this->bendahara, ['nama' => 'Infak', 'sifat' => 'sekali']), 'nama');

        app(HapusJenisTagihan::class)->handle($this->bendahara, $jenis);
        $this->assertNull($kategori->fresh());
    }

    public function test_setiap_jenis_bawaan_punya_kategori_otomatis_dan_ada_kategori_pengembalian(): void
    {
        $this->assertSame(JenisTagihan::query()->count(), KategoriKas::query()->whereNotNull('jenis_tagihan_id')->count());
        $this->assertSame(ArahKategori::Keluar, KategoriKas::query()->where('kode', KategoriKas::KODE_PENGEMBALIAN)->sole()->arah);
    }

    public function test_kategori_otomatis_tidak_dapat_diubah_dinonaktifkan_atau_dihapus(): void
    {
        $spp = KategoriKas::untukJenis(JenisTagihan::berkode(KodeJenisTagihan::Spp));
        $pengembalian = KategoriKas::pengembalian();

        $this->assertDitolak(fn () => app(SimpanKategoriKas::class)->handle($this->bendahara, ['nama' => 'Iuran', 'arah' => 'masuk'], $spp), 'nama');
        $this->assertDitolak(fn () => app(AturAktifKategoriKas::class)->handle($this->bendahara, $pengembalian, false), 'aktif');
        $this->assertDitolak(fn () => app(HapusKategoriKas::class)->handle($this->bendahara, $spp), 'kategori');
    }

    public function test_kategori_manual_unik_per_arah_dan_yang_dipakai_tidak_dapat_dihapus(): void
    {
        $this->assertDitolak(fn () => app(SimpanKategoriKas::class)->handle($this->bendahara, ['nama' => 'Infak', 'arah' => 'masuk']), 'nama');
        $keluar = app(SimpanKategoriKas::class)->handle($this->bendahara, ['nama' => 'Infak', 'arah' => 'keluar']);

        $this->catat('keluar', 1_000);
        $this->assertDitolak(fn () => app(HapusKategoriKas::class)->handle($this->bendahara, $this->atk), 'kategori');
        $this->assertDitolak(fn () => app(SimpanKategoriKas::class)->handle($this->bendahara, ['nama' => 'ATK', 'arah' => 'masuk'], $this->atk), 'arah');

        app(HapusKategoriKas::class)->handle($this->bendahara, $keluar);
        $this->assertNull($keluar->fresh());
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
    public function test_selain_bendahara_dan_admin_tidak_dapat_mengubah_kas(PeranBawaan $peran): void
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $baris = $this->catat('masuk', 10_000);

        foreach ([
            fn () => app(CatatKas::class)->handle($akun, ['jenis' => 'masuk', 'tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'kategori_kas_id' => $this->infak->id, 'nominal' => 1]),
            fn () => app(PindahDana::class)->handle($akun, ['tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'akun_kas_tujuan_id' => $this->bank->id, 'nominal' => 1]),
            fn () => app(BatalkanTransaksiKas::class)->handle($akun, $baris, 'x'),
            fn () => app(SimpanAkunKas::class)->handle($akun, ['nama' => 'X', 'jenis' => 'tunai', 'saldo_awal' => 0, 'tanggal_saldo_awal' => '2027-03-01']),
            fn () => app(AturAktifAkunKas::class)->handle($akun, $this->bank, false),
            fn () => app(HapusAkunKas::class)->handle($akun, $this->bank),
            fn () => app(SimpanKategoriKas::class)->handle($akun, ['nama' => 'X', 'arah' => 'masuk']),
            fn () => app(AturAktifKategoriKas::class)->handle($akun, $this->atk, false),
            fn () => app(HapusKategoriKas::class)->handle($akun, $this->atk),
        ] as $kerja) {
            try {
                $kerja();
                $this->fail("{$peran->value} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_admin_boleh_mencatat_kas(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $baris = app(CatatKas::class)->handle($admin, ['jenis' => 'masuk', 'tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'kategori_kas_id' => $this->infak->id, 'nominal' => 1_000]);

        $this->assertSame($admin->id, $baris->dicatat_oleh_id);
    }
}
