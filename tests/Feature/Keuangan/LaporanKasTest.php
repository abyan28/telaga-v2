<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BatalkanTransaksiKas;
use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\PindahDana;
use App\Actions\Keuangan\SetoranLangsung;
use App\Actions\Keuangan\TarikTabungan;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Keuangan\LaporanKas;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\LaporanKas as Laporan;
use App\Support\Keuangan\PeriodeLaporan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Laporan kas bulanan (spec 5.2): saldo awal, uang masuk dan keluar per kategori, titipan, pindah dana, dan saldo
 * akhir sama dengan hitungan manual dan dengan saldo akun di buku besar.
 */
class LaporanKasTest extends TestCase
{
    use DataAkademikUji;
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
     */
    private function isiKas(): void
    {
        $this->kas('masuk', '2027-02-10', 50_000, $this->tunai);
        $this->kas('keluar', '2027-02-11', 20_000, $this->tunai);
        $this->kas('masuk', '2027-03-02', 70_000, $this->bank);
        $this->kas('keluar', '2027-03-03', 30_000, $this->tunai);
        app(PindahDana::class)->handle($this->bendahara, ['tanggal' => '2027-03-04', 'akun_kas_id' => $this->tunai->id, 'akun_kas_tujuan_id' => $this->bank->id, 'nominal' => 25_000]);

        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        app(SetoranLangsung::class)->handle($this->bendahara, ['murid_id' => $murid->id, 'tanggal' => '2027-03-05', 'nominal' => 40_000, 'akun_kas_id' => $this->tunai->id]);
        app(TarikTabungan::class)->handle($this->bendahara, ['murid_id' => $murid->id, 'tanggal' => '2027-03-06', 'akun_kas_id' => $this->tunai->id, 'nominal' => 10_000, 'penerima' => 'Ibu Aisyah', 'keterangan' => 'Uji']);
    }

    public function test_laporan_semua_akun_sama_dengan_hitungan_manual(): void
    {
        $this->isiKas();

        $laporan = (new Laporan)->handle(Carbon::parse('2027-03-01'));

        $this->assertSame(1_130_000, $laporan['saldoAwal']);
        $this->assertSame([['kategori' => 'Infak', 'jumlah' => 70_000]], $laporan['masuk']);
        $this->assertSame(70_000, $laporan['totalMasuk']);
        $this->assertSame([['kategori' => 'ATK', 'jumlah' => 30_000]], $laporan['keluar']);
        $this->assertSame(40_000, $laporan['titipanMasuk']);
        $this->assertSame(10_000, $laporan['titipanKeluar']);
        $this->assertNull($laporan['pindahMasuk']);
        $this->assertSame(1_200_000, $laporan['saldoAkhir']);
        // Tabungan 40.000 - 10.000, dan sisanya uang milik sekolah.
        $this->assertSame(30_000, $laporan['saldoTabungan']);
        $this->assertSame(1_170_000, $laporan['uangSekolah']);
        $this->assertSame(
            ['BSI Sekolah' => 1_095_000, 'Kas Tunai' => 105_000],
            collect($laporan['perAkun'])->pluck('saldoAkhir', 'nama')->all(),
        );
    }

    public function test_laporan_satu_akun_memuat_pindah_dana_dan_saldo_akhirnya_sama_dengan_buku_besar(): void
    {
        $this->isiKas();
        $kas = new Laporan;

        $tunai = $kas->handle(Carbon::parse('2027-03-01'), $this->tunai);
        $bank = $kas->handle(Carbon::parse('2027-03-01'), $this->bank);

        $this->assertSame(130_000, $tunai['saldoAwal']);
        $this->assertSame([], $tunai['masuk']);
        $this->assertSame(30_000, $tunai['totalKeluar']);
        $this->assertSame(40_000, $tunai['titipanMasuk']);
        $this->assertSame(10_000, $tunai['titipanKeluar']);
        $this->assertSame(0, $tunai['pindahMasuk']);
        $this->assertSame(25_000, $tunai['pindahKeluar']);
        $this->assertSame(105_000, $tunai['saldoAkhir']);
        $this->assertSame(105_000, app(BukuKas::class)->saldo($this->tunai));

        $this->assertSame(1_000_000, $bank['saldoAwal']);
        $this->assertSame(70_000, $bank['totalMasuk']);
        $this->assertSame(25_000, $bank['pindahMasuk']);
        $this->assertSame(0, $bank['pindahKeluar']);
        $this->assertSame(1_095_000, $bank['saldoAkhir']);
        $this->assertSame(app(BukuKas::class)->saldo($this->bank), $bank['saldoAkhir']);
    }

    public function test_saldo_awal_bulan_berikutnya_sama_dengan_saldo_akhir_bulan_sebelumnya(): void
    {
        $this->isiKas();
        $kas = new Laporan;

        foreach ([null, $this->tunai, $this->bank] as $akun) {
            $januari = $kas->handle(Carbon::parse('2027-01-01'), $akun);
            $februari = $kas->handle(Carbon::parse('2027-02-01'), $akun);
            $maret = $kas->handle(Carbon::parse('2027-03-01'), $akun);

            $this->assertSame($januari['saldoAkhir'], $februari['saldoAwal']);
            $this->assertSame($februari['saldoAkhir'], $maret['saldoAwal']);
        }

        $this->assertSame(1_100_000, $kas->handle(Carbon::parse('2027-01-01'))['saldoAwal']);
    }

    public function test_pembatalan_di_bulan_yang_sama_saling_menghapus(): void
    {
        $asal = $this->kas('masuk', '2027-03-02', 70_000, $this->bank);

        app(BatalkanTransaksiKas::class)->handle($this->bendahara, $asal, 'Salah ketik');

        $laporan = (new Laporan)->handle(Carbon::parse('2027-03-01'));

        $this->assertSame([], $laporan['masuk']);
        $this->assertSame(0, $laporan['totalMasuk']);
        $this->assertSame(1_100_000, $laporan['saldoAkhir']);
    }

    public function test_pembatalan_catatan_bulan_lalu_mengubah_laporan_bulan_itu(): void
    {
        $asal = $this->kas('masuk', '2027-02-10', 50_000, $this->tunai);

        app(BatalkanTransaksiKas::class)->handle($this->bendahara, $asal, 'Salah ketik');

        $kas = new Laporan;
        $februari = $kas->handle(Carbon::parse('2027-02-01'));
        $maret = $kas->handle(Carbon::parse('2027-03-01'));

        // Tanpa tutup buku (Task 14.8), koreksi bertanggal catatan semula, sehingga keduanya saling menghapus di Februari.
        $this->assertSame([], $februari['masuk']);
        $this->assertSame([], $maret['masuk']);
        $this->assertSame(1_100_000, $februari['saldoAkhir']);
        $this->assertSame(1_100_000, $maret['saldoAwal']);
        $this->assertArrayNotHasKey('ditutup', $februari);
    }

    public function test_laporan_periode_menjumlah_semua_bulannya(): void
    {
        $this->isiKas();
        $tahun = $this->buatTahun(2026);
        $genap = $tahun->semester->firstWhere('jenis.value', 'genap');

        foreach ([PeriodeLaporan::dari('tahun', '2027'), PeriodeLaporan::dari('semester', (string) $genap->id), PeriodeLaporan::dari('tahun_ajaran', (string) $tahun->id)] as $periode) {
            $laporan = (new Laporan)->handle($periode->dari, null, $periode->sampai);

            // Tahun ajaran 2026/2027 mulai Juli 2026, sebelum akun kas dibuat, jadi saldonya tercatat sebagai saldo awal baru.
            $this->assertSame(1_100_000, $laporan['saldoAwal'] + $laporan['saldoAwalBaru'], $periode->nama);
            $this->assertSame([['kategori' => 'Infak', 'jumlah' => 120_000]], $laporan['masuk'], $periode->nama);
            $this->assertSame([['kategori' => 'ATK', 'jumlah' => 50_000]], $laporan['keluar'], $periode->nama);
            $this->assertSame(1_200_000, $laporan['saldoAkhir'], $periode->nama);
        }

        // Semester dan tahun ajaran dibulatkan ke bulan penuh (Keputusan 1).
        $semester = PeriodeLaporan::dari('semester', (string) $genap->id);
        $this->assertSame(['2027-01-01', '2027-06-30'], [$semester->dari->toDateString(), $semester->sampai->toDateString()]);
        $this->assertSame('Semester Genap 2026/2027', $semester->nama);
        $tahunAjaran = PeriodeLaporan::dari('tahun_ajaran', (string) $tahun->id);
        $this->assertSame(['2026-07-01', '2027-06-30'], [$tahunAjaran->dari->toDateString(), $tahunAjaran->sampai->toDateString()]);
        $this->assertCount(12, $tahunAjaran->daftarBulan());
    }

    public function test_akun_yang_dibuat_di_tengah_bulan_masuk_saldo_awal_baru(): void
    {
        $baru = AkunKas::factory()->create(['nama' => 'Kas Kecil', 'saldo_awal' => 15_000, 'tanggal_saldo_awal' => '2027-03-08']);

        $semua = (new Laporan)->handle(Carbon::parse('2027-03-01'));
        $februari = (new Laporan)->handle(Carbon::parse('2027-02-01'));
        $akun = (new Laporan)->handle(Carbon::parse('2027-03-01'), $baru);

        $this->assertSame(1_100_000, $semua['saldoAwal']);
        $this->assertSame(15_000, $semua['saldoAwalBaru']);
        $this->assertSame(1_115_000, $semua['saldoAkhir']);
        $this->assertSame(0, $akun['saldoAwal']);
        $this->assertSame(15_000, $akun['saldoAkhir']);
        $this->assertSame(1_100_000, $februari['saldoAkhir']);
        $this->assertSame(0, $februari['saldoAwalBaru']);
        $this->assertSame(app(BukuKas::class)->saldo($baru), $akun['saldoAkhir']);
    }

    public function test_pilihan_periode_dimulai_dari_tanggal_mulai_dan_terbaru_di_atas(): void
    {
        $tahun = $this->buatTahun(2026);
        $this->buatTahun(2027);

        $this->assertSame(['2027-03', '2027-02', '2027-01'], array_keys(PeriodeLaporan::pilihan('bulan')));
        $this->assertSame('Maret 2027', PeriodeLaporan::pilihan('bulan')['2027-03']);
        $this->assertSame([2027], array_keys(PeriodeLaporan::pilihan('tahun')));
        // Semester Ganjil 2026 selesai sebelum tanggal mulai, dan tahun ajaran 2027/2028 belum mulai.
        $this->assertSame(['Semester Genap 2026/2027'], array_values(PeriodeLaporan::pilihan('semester')));
        $this->assertSame([(string) $tahun->id => 'Tahun Ajaran 2026/2027'], PeriodeLaporan::pilihan('tahun_ajaran'));
        // Pilihan yang tidak sah kembali ke bulan ini.
        $this->assertSame('Maret 2027', PeriodeLaporan::dari('semester', '99999')->nama);
        $this->assertSame('Maret 2027', PeriodeLaporan::dari('ngawur', '2027')->nama);
        $this->assertSame('Maret 2027', PeriodeLaporan::dari('bulan', '2027-13')->nama);
    }

    public function test_halaman_menampilkan_laporan_dan_mengikuti_pilihan_akun(): void
    {
        $this->isiKas();
        $this->actingAs($this->bendahara);

        Livewire::test(LaporanKas::class)
            ->assertSuccessful()
            ->assertSet('data.periode', 'bulan')
            ->assertSet('data.nilai', '2027-03')
            ->assertSee('Semua akun')
            ->assertSee('Rp1.200.000')
            ->assertSee('Uang milik sekolah')
            ->set('data.akun', (string) $this->tunai->id)
            ->assertSee('Kas Tunai')
            ->assertSee('Rp105.000')
            ->assertDontSee('Uang milik sekolah')
            ->set('data.nilai', '2027-02')
            ->assertSee('Rp130.000')
            ->set('data.periode', 'tahun')
            ->assertSet('data.nilai', '2027')
            ->assertSee('Tahun 2027')
            ->assertSee('Rp105.000');
    }

    public function test_halaman_menolak_pilihan_bulan_yang_tidak_sah_tanpa_galat(): void
    {
        $this->actingAs($this->bendahara);

        Livewire::test(LaporanKas::class)
            ->set('data.nilai', 'bukan-bulan')
            ->set('data.akun', '99999')
            ->assertSuccessful()
            ->assertSee('Semua akun');
    }
}
