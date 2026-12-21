<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BatalkanTransaksiKas;
use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\PindahDana;
use App\Actions\Keuangan\SetoranLangsung;
use App\Actions\Keuangan\TarikTabungan;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Keuangan\LaporanKas;
use App\Filament\Pages\Keuangan\MutasiAkun;
use App\Filament\Pages\Keuangan\RingkasanKeuangan;
use App\Filament\Resources\Keuangan\TransaksiKas\Pages\ManageTransaksiKas;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Keuangan\BentukLaporan;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\MutasiAkun as Mutasi;
use App\Support\Keuangan\PeriodeLaporan;
use App\Support\Keuangan\RingkasanKeuangan as Ringkasan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Ringkasan Keuangan, strip kartu, dan Mutasi Akun (Task 14.11): hitungan, izin, saldo berjalan, dan unduhan.
 */
class RingkasanDanMutasiAkunTest extends TestCase
{
    use DataMuridUji;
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

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 100_000]);
        $this->bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah', 'saldo_awal' => 1_000_000]);
        $this->infak = KategoriKas::query()->create(['nama' => 'Infak', 'arah' => ArahKategori::Masuk]);
        $this->atk = KategoriKas::query()->create(['nama' => 'ATK', 'arah' => ArahKategori::Keluar]);
    }

    private function kas(string $jenis, string $tanggal, int $nominal, AkunKas $akun): TransaksiKas
    {
        return app(CatatKas::class)->handle($this->bendahara, [
            'jenis' => $jenis,
            'tanggal' => $tanggal,
            'akun_kas_id' => $akun->id,
            'kategori_kas_id' => $jenis === 'masuk' ? $this->infak->id : $this->atk->id,
            'nominal' => $nominal,
            'keterangan' => 'Uji',
        ]);
    }

    /**
     * Februari: infak masuk tunai 50.000 dan ATK keluar tunai 20.000. Maret: infak masuk bank 70.000, ATK keluar tunai
     * 30.000, pindah tunai ke bank 25.000, setoran tabungan 40.000 ke tunai, penarikan tabungan 10.000 dari tunai.
     * Saldo akhir Maret: Kas Tunai 105.000, BSI Sekolah 1.095.000, tabungan 30.000.
     *
     * @return array{keluar: TransaksiKas, pindah: TransaksiKas}
     */
    private function isiKas(): array
    {
        $this->kas('masuk', '2027-02-10', 50_000, $this->tunai);
        $this->kas('keluar', '2027-02-11', 20_000, $this->tunai);
        $this->kas('masuk', '2027-03-02', 70_000, $this->bank);
        $keluar = $this->kas('keluar', '2027-03-03', 30_000, $this->tunai);
        $pindah = app(PindahDana::class)->handle($this->bendahara, ['tanggal' => '2027-03-04', 'akun_kas_id' => $this->tunai->id, 'akun_kas_tujuan_id' => $this->bank->id, 'nominal' => 25_000]);

        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        app(SetoranLangsung::class)->handle($this->bendahara, ['murid_id' => $murid->id, 'tanggal' => '2027-03-05', 'nominal' => 40_000, 'akun_kas_id' => $this->tunai->id]);
        app(TarikTabungan::class)->handle($this->bendahara, ['murid_id' => $murid->id, 'tanggal' => '2027-03-06', 'akun_kas_id' => $this->tunai->id, 'nominal' => 10_000, 'penerima' => 'Ibu Aisyah', 'keterangan' => 'Uji']);

        return ['keluar' => $keluar, 'pindah' => $pindah];
    }

    public function test_ringkasan_menghitung_masuk_keluar_saldo_akun_tabungan_dan_uang_sekolah(): void
    {
        $this->isiKas();

        $maret = (new Ringkasan)->handle(PeriodeLaporan::dari('bulan', '2027-03'));

        // Titipan tabungan dan pindah dana tidak dihitung sebagai uang masuk atau keluar.
        $this->assertSame(70_000, $maret['masuk']);
        $this->assertSame(30_000, $maret['keluar']);
        $this->assertSame(40_000, $maret['arusBersih']);
        $this->assertSame(['BSI Sekolah' => 1_095_000, 'Kas Tunai' => 105_000], array_column($maret['akun'], 'saldo', 'nama'));
        $this->assertSame(1_200_000, $maret['totalSaldo']);
        $this->assertSame(30_000, $maret['saldoTabungan']);
        $this->assertSame(1_170_000, $maret['uangSekolah']);
        $this->assertSame(91, array_column($maret['akun'], 'porsi', 'nama')['BSI Sekolah']);

        // Februari: saldo dibaca pada akhir periode, bukan hari ini.
        $februari = (new Ringkasan)->handle(PeriodeLaporan::dari('bulan', '2027-02'));
        $this->assertSame(50_000, $februari['masuk']);
        $this->assertSame(20_000, $februari['keluar']);
        $this->assertSame(1_130_000, $februari['totalSaldo']);
        $this->assertSame(0, $februari['saldoTabungan']);
    }

    public function test_ringkasan_koreksi_menghapus_catatan_dan_akun_nonaktif_tanpa_saldo_disembunyikan(): void
    {
        $dibatalkan = $this->isiKas()['keluar'];
        app(BatalkanTransaksiKas::class)->handle($this->bendahara, $dibatalkan, 'Salah catat');
        $kosong = AkunKas::factory()->create(['nama' => 'Kas Lama', 'aktif' => false]);
        $berisi = AkunKas::factory()->create(['nama' => 'Kas Simpanan', 'saldo_awal' => 5_000, 'aktif' => false]);

        $maret = (new Ringkasan)->handle(PeriodeLaporan::dari('bulan', '2027-03'));

        $this->assertSame(0, $maret['keluar']);
        $nama = array_column($maret['akun'], 'nama');
        $this->assertNotContains($kosong->nama, $nama);
        $this->assertContains($berisi->nama, $nama);
    }

    public function test_akun_kas_yang_tanggal_saldo_awalnya_belum_lewat_tidak_ikut_ringkasan(): void
    {
        AkunKas::factory()->create(['nama' => 'Kas Baru', 'saldo_awal' => 9_000, 'tanggal_saldo_awal' => '2027-03-09']);

        $februari = (new Ringkasan)->handle(PeriodeLaporan::dari('bulan', '2027-02'));
        $maret = (new Ringkasan)->handle(PeriodeLaporan::dari('bulan', '2027-03'));

        $this->assertNotContains('Kas Baru', array_column($februari['akun'], 'nama'));
        $this->assertContains('Kas Baru', array_column($maret['akun'], 'nama'));
    }

    public function test_mutasi_akun_tunai_menjumlah_dan_saldo_berjalan_menutup(): void
    {
        $this->isiKas();
        $dari = Carbon::parse('2027-03-01');
        $sampai = Carbon::parse('2027-03-10');

        $r = (new Mutasi)->handle($this->tunai, $dari, $sampai);

        $this->assertSame(130_000, $r['saldoAwal']);
        // Titipan tabungan ikut uang masuk dan keluar akun karena mengubah saldo akun.
        $this->assertSame(40_000, $r['masuk']);
        $this->assertSame(40_000, $r['keluar']);
        $this->assertSame(40_000, $r['titipanMasuk']);
        $this->assertSame(10_000, $r['titipanKeluar']);
        $this->assertSame(-25_000, $r['pindahBersih']);
        $this->assertSame(105_000, $r['saldoAkhir']);
        $this->assertSame($r['saldoAkhir'], app(BukuKas::class)->saldo($this->tunai));

        $baris = (new Mutasi)->kueri($this->tunai, $dari, $sampai)->get();

        $this->assertSame([100_000, 75_000, 115_000, 105_000], $baris->map(fn (TransaksiKas $b): int => (int) $b->getAttribute('saldo'))->all());
        $this->assertSame(['keluar', 'pindah', 'titipan_masuk', 'titipan_keluar'], $baris->map(fn (TransaksiKas $b): string => $b->jenis->value)->all());
    }

    public function test_mutasi_akun_bank_mencatat_pindah_dana_masuk_dan_tidak_menghitungnya_uang_masuk(): void
    {
        $this->isiKas();

        $r = (new Mutasi)->handle($this->bank, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-10'));
        $baris = (new Mutasi)->kueri($this->bank, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-10'))->get();

        $this->assertSame(1_000_000, $r['saldoAwal']);
        $this->assertSame(70_000, $r['masuk']);
        $this->assertSame(0, $r['keluar']);
        $this->assertSame(25_000, $r['pindahBersih']);
        $this->assertSame(1_095_000, $r['saldoAkhir']);
        $this->assertSame([1_070_000, 1_095_000], $baris->map(fn (TransaksiKas $b): int => (int) $b->getAttribute('saldo'))->all());
        // Pindah dana dari akun lain tampil di kolom Masuk akun tujuan, dan di kolom Keluar akun asal.
        $pindah = $baris->last();
        $this->assertSame(['arah' => 'masuk', 'tanda' => '+'], Mutasi::tampil($pindah, $this->bank->id));
        $this->assertSame(['arah' => 'keluar', 'tanda' => '−'], Mutasi::tampil($pindah, $this->tunai->id));
    }

    public function test_mutasi_akun_koreksi_menjadi_baris_sendiri_dan_saldo_tetap_cocok_dengan_buku_besar(): void
    {
        $keluar = $this->isiKas()['keluar'];
        app(BatalkanTransaksiKas::class)->handle($this->bendahara, $keluar, 'Salah catat');

        $dari = Carbon::parse('2027-03-01');
        $sampai = Carbon::parse('2027-03-10');
        $r = (new Mutasi)->handle($this->tunai, $dari, $sampai);
        $baris = (new Mutasi)->kueri($this->tunai, $dari, $sampai)->with(Mutasi::RELASI)->get();

        // Uang keluar bersih nol (30.000 dikurangi koreksi 30.000), tinggal titipan 10.000.
        $this->assertSame(10_000, $r['keluar']);
        $this->assertSame(135_000, $r['saldoAkhir']);
        $this->assertSame(app(BukuKas::class)->saldo($this->tunai), (int) $baris->last()->getAttribute('saldo'));
        $this->assertCount(5, $baris);

        $koreksi = $baris->first(fn (TransaksiKas $b): bool => $b->adalahPembalik());
        $this->assertSame(['arah' => 'keluar', 'tanda' => '−'], Mutasi::tampil($koreksi, $this->tunai->id));
        $this->assertStringContainsString('Koreksi', (string) Mutasi::rincian($koreksi));
    }

    public function test_mutasi_akun_yang_saldo_awalnya_di_tengah_periode_memakai_saldo_awal_sebagai_awal_periode(): void
    {
        $baru = AkunKas::factory()->create(['nama' => 'Kas Baru', 'saldo_awal' => 50_000, 'tanggal_saldo_awal' => '2027-03-08']);
        $this->kas('masuk', '2027-03-09', 10_000, $baru);

        $r = (new Mutasi)->handle($baru, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-10'));
        $baris = (new Mutasi)->kueri($baru, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-10'))->get();

        $this->assertSame(50_000, $r['saldoAwal']);
        $this->assertSame(60_000, $r['saldoAkhir']);
        $this->assertSame([60_000], $baris->map(fn (TransaksiKas $b): int => (int) $b->getAttribute('saldo'))->all());
    }

    public function test_halaman_ringkasan_menampilkan_kartu_saldo_akun_dan_butir_tindak_lanjut(): void
    {
        $this->isiKas();
        $this->actingAs($this->bendahara);

        Livewire::test(RingkasanKeuangan::class)
            ->assertSuccessful()
            ->assertSet('data.periode', 'bulan')
            ->assertSet('data.nilai', '2027-03')
            ->assertSeeHtml('data-strip="ringkasan"')
            ->assertSee('Uang Milik Sekolah')
            ->assertSee('Rp1.170.000')
            ->assertSee('+Rp70.000')
            ->assertSee('−Rp30.000')
            ->assertSee('+Rp40.000')
            ->assertSee('BSI Sekolah')
            ->assertSee('Rp1.095.000')
            ->assertSee('Perlu Ditindaklanjuti')
            ->assertSee('Tunggakan lewat jatuh tempo')
            ->assertSee('Bukti transfer menunggu verifikasi')
            ->assertSee('Setoran tabungan belum diterima')
            ->set('data.nilai', '2027-02')
            ->assertSee('Rp1.130.000');
    }

    public function test_kepala_ra_melihat_ringkasan_tanpa_butir_yang_bukan_izinnya(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());

        Livewire::test(RingkasanKeuangan::class)
            ->assertSuccessful()
            ->assertSee('Tunggakan lewat jatuh tempo')
            ->assertDontSee('Bukti transfer menunggu verifikasi')
            ->assertDontSee('Setoran tabungan belum diterima');
    }

    public function test_izin_ringkasan_dan_mutasi_akun(): void
    {
        foreach ([PeranBawaan::Admin, PeranBawaan::Bendahara, PeranBawaan::KepalaRa] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create());
            $this->get('/staf/kas/ringkasan')->assertOk();
            $this->get('/staf/kas/mutasi-akun')->assertOk();
        }

        foreach ([PeranBawaan::Operator, PeranBawaan::Guru] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create());
            $this->get('/staf/kas/ringkasan')->assertForbidden();
            $this->get('/staf/kas/mutasi-akun')->assertForbidden();
            $this->get(route('mutasi-akun.unduh', ['format' => 'xlsx', 'akun' => $this->tunai->id]))->assertForbidden();
        }
    }

    public function test_halaman_mutasi_akun_menampilkan_baris_berurutan_dengan_saldo_berjalan(): void
    {
        $aset = $this->isiKas();
        $this->actingAs($this->bendahara);

        Livewire::test(MutasiAkun::class, [])
            ->assertSuccessful()
            ->set('data.akun', $this->tunai->id)
            ->set('data.dari', '2027-03-01')
            ->set('data.sampai', '2027-03-10')
            ->assertSeeHtml('data-strip="mutasi-akun"')
            ->assertSee('Rp130.000')
            ->assertSee('Rp105.000')
            ->assertCanSeeTableRecords(
                TransaksiKas::query()->where('akun_kas_id', $this->tunai->id)->whereBetween('tanggal', ['2027-03-01', '2027-03-10'])->orderBy('tanggal')->orderBy('id')->get(),
                inOrder: true,
            )
            ->assertTableColumnStateSet('saldo', 'Rp75.000', $aset['pindah'])
            ->assertTableColumnStateSet('keluar', '−Rp25.000', $aset['pindah'])
            ->assertTableColumnStateSet('masuk', null, $aset['pindah'])
            ->assertTableColumnStateSet('keluar', '−Rp30.000', $aset['keluar'])
            ->assertSeeHtml('data-baris="saldo-awal"')
            ->assertSeeHtml('data-baris="saldo-akhir"');
    }

    public function test_halaman_mutasi_akun_membawa_akun_dari_alamat_dan_menjaga_saldo_di_halaman_berikutnya(): void
    {
        $this->kas('masuk', '2027-03-01', 5_000_000, $this->tunai);

        for ($i = 1; $i <= 30; $i++) {
            $this->kas('keluar', '2027-03-02', 1_000, $this->tunai);
        }

        $this->actingAs($this->bendahara);
        $semua = (new Mutasi)->kueri($this->tunai, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-10'))->get();
        $this->assertCount(31, $semua);

        $uji = Livewire::withQueryParams(['akun' => $this->tunai->id])->test(MutasiAkun::class)->assertSet('data.akun', $this->tunai->id);
        $uji->call('gotoPage', 2);
        $terakhir = $semua->last();

        $this->assertSame(100_000 + 5_000_000 - 30_000, (int) $terakhir->getAttribute('saldo'));
        $uji->assertTableColumnStateSet('saldo', 'Rp5.070.000', $terakhir);
    }

    public function test_rentang_mutasi_akun_yang_tidak_sah_kembali_ke_bulan_ini_dan_tidak_melewati_hari_ini(): void
    {
        $halaman = new MutasiAkun;

        $halaman->data = ['dari' => 'bukan-tanggal', 'sampai' => '2030-01-01'];
        [$dari, $sampai] = $halaman->rentang();
        $this->assertSame('2027-03-01', $dari->toDateString());
        $this->assertSame('2027-03-10', $sampai->toDateString());

        $halaman->data = ['dari' => '2027-02-30', 'sampai' => '2027-03-02'];
        [$dari, $sampai] = $halaman->rentang();
        $this->assertSame('2027-03-01', $dari->toDateString());
        $this->assertSame('2027-03-02', $sampai->toDateString());

        // Akhir yang mendahului awal disamakan dengan awal, dan awal di masa depan dipotong ke hari ini.
        $halaman->data = ['dari' => '2027-03-09', 'sampai' => '2027-03-02'];
        [$dari, $sampai] = $halaman->rentang();
        $this->assertSame('2027-03-09', $sampai->toDateString());

        $halaman->data = ['dari' => '2027-04-01', 'sampai' => '2027-04-05'];
        [$dari, $sampai] = $halaman->rentang();
        $this->assertSame('2027-03-10', $dari->toDateString());
        $this->assertSame('2027-03-10', $sampai->toDateString());
    }

    public function test_strip_catatan_kas_mengikuti_filter_akun_dan_bulan(): void
    {
        $this->isiKas();
        $this->actingAs($this->bendahara);

        $uji = Livewire::test(ManageTransaksiKas::class);
        $semua = $this->nilaiKartu($uji->instance());
        // Semua catatan: masuk 50.000 + 70.000, keluar 20.000 + 30.000, saldo semua akun hari ini.
        $this->assertSame('+Rp120.000', $semua['masuk']);
        $this->assertSame('−Rp50.000', $semua['keluar']);
        $this->assertSame('+Rp70.000', $semua['selisih']);
        $this->assertSame('Rp1.200.000', $semua['saldo-akhir']);

        $tunai = $this->nilaiKartu($uji->filterTable('akun', $this->tunai->id)->filterTable('bulan', '2027-02')->instance());
        $this->assertSame('+Rp50.000', $tunai['masuk']);
        $this->assertSame('−Rp20.000', $tunai['keluar']);
        $this->assertSame('Rp130.000', $tunai['saldo-akhir']);
        $uji->assertSeeHtml('data-strip="catatan-kas"');
    }

    /**
     * Nilai kartu strip Catatan Kas menurut kuncinya.
     *
     * @return array<string, string>
     */
    private function nilaiKartu(object $halaman): array
    {
        $this->assertInstanceOf(ManageTransaksiKas::class, $halaman);

        return array_column($halaman->kartu(), 'nilai', 'kunci');
    }

    public function test_strip_laporan_kas_memakai_angka_laporan(): void
    {
        $this->isiKas();
        $this->actingAs($this->bendahara);

        Livewire::test(LaporanKas::class)
            ->assertSeeHtml('data-strip="laporan-kas"')
            ->assertSee('+Rp70.000')
            ->assertSee('−Rp30.000')
            ->assertSee('Selisih');
    }

    public function test_unduhan_mutasi_memuat_semua_baris_periode_dan_dicatat_di_log(): void
    {
        $this->kas('masuk', '2027-03-01', 5_000_000, $this->tunai);

        for ($i = 1; $i <= 60; $i++) {
            $this->kas('keluar', '2027-03-02', 1_000, $this->tunai);
        }

        $laporan = (new BentukLaporan)->mutasi($this->tunai, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-10'));
        $mutasi = collect($laporan['bagian'])->firstWhere('judul', 'Mutasi');
        $this->assertCount(61, $mutasi['baris']);
        $this->assertSame(['Total', '', 5_000_000, 60_000, 100_000 + 5_000_000 - 60_000], $mutasi['jumlah']);
        $this->assertSame(5_040_000, $mutasi['baris'][60][4]);

        $this->actingAs($this->bendahara);
        $alamat = fn (string $format): string => route('mutasi-akun.unduh', ['format' => $format, 'akun' => $this->tunai->id, 'dari' => '2027-03-01', 'sampai' => '2027-03-10']);

        $xlsx = $this->get($alamat('xlsx'))->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $xlsx->headers->get('Content-Type'));
        $berkas = tempnam(sys_get_temp_dir(), 'mutasi').'.xlsx';
        file_put_contents($berkas, $xlsx->getContent());
        $lembar = IOFactory::load($berkas)->getSheetByName('Mutasi');
        unlink($berkas);
        // Judul, saringan, waktu unduh, baris kosong, baris kepala kolom, lalu 61 baris data dan satu baris total.
        $this->assertNotNull($lembar);
        $this->assertGreaterThanOrEqual(61 + 1 + 5, $lembar->getHighestRow());

        $pdf = $this->get($alamat('pdf'))->assertOk();
        $this->assertStringContainsString('pdf', (string) $pdf->headers->get('Content-Type'));
        $this->assertSame(2, LogAktivitas::query()->where('aksi', AksiLog::Ekspor)->count());
    }

    public function test_unduhan_mutasi_menolak_akun_yang_tidak_ada_dan_format_asing(): void
    {
        $this->actingAs($this->bendahara);

        $this->get(route('mutasi-akun.unduh', ['format' => 'xlsx', 'akun' => 99999]))->assertNotFound();
        $this->get(route('mutasi-akun.unduh', ['format' => 'csv', 'akun' => $this->tunai->id]))->assertNotFound();
    }
}
