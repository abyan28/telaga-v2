<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\CatatKas;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Keuangan\LaporanKas;
use App\Filament\Pages\Keuangan\LaporanTabungan;
use App\Filament\Pages\Keuangan\RekapTunggakan;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Ekspor\BukuLaporan;
use App\Support\Keuangan\BentukLaporan;
use App\Support\Keuangan\PeriodeLaporan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Unduhan laporan keuangan Excel dan PDF (spec 5.3): angka tersimpan sebagai angka, judul dan saringan tertulis di atas
 * tabel, nilainya sama dengan halaman, dan hanya pemegang `laporan_keuangan.lihat` yang dapat mengunduh.
 */
class UnduhLaporanKeuanganTest extends TestCase
{
    use DataAkademikUji;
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

    /**
     * Membaca isi berkas Excel hasil unduhan.
     */
    private function baca(string $isi): Spreadsheet
    {
        $jalur = tempnam(sys_get_temp_dir(), 'ujilap');
        file_put_contents($jalur, $isi);
        $buku = IOFactory::load($jalur);
        @unlink($jalur);

        return $buku;
    }

    /**
     * Maret: infak masuk bank 70.000 dan ATK keluar tunai 30.000; saldo awal tunai 100.000 dan bank 1.000.000.
     */
    private function isiKas(): void
    {
        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 100_000]);
        $bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah', 'saldo_awal' => 1_000_000]);
        $infak = KategoriKas::query()->create(['nama' => 'Infak', 'arah' => ArahKategori::Masuk]);
        $atk = KategoriKas::query()->create(['nama' => 'ATK', 'arah' => ArahKategori::Keluar]);

        foreach ([['masuk', '2027-03-02', 70_000, $bank, $infak], ['keluar', '2027-03-03', 30_000, $tunai, $atk]] as [$jenis, $tanggal, $nominal, $akun, $kategori]) {
            app(CatatKas::class)->handle($this->bendahara, ['jenis' => $jenis, 'tanggal' => $tanggal, 'akun_kas_id' => $akun->id, 'kategori_kas_id' => $kategori->id, 'nominal' => $nominal, 'keterangan' => 'Uji']);
        }
    }

    public function test_excel_kas_menyimpan_angka_sebagai_angka_dengan_judul_dan_saringan_di_atas(): void
    {
        $this->isiKas();

        $respons = $this->actingAs($this->bendahara)->get(route('laporan-keuangan.unduh', ['jenis' => 'kas', 'format' => 'xlsx', 'periode' => 'bulan', 'nilai' => '2027-03']))->assertOk();
        $buku = $this->baca($respons->getContent());

        $this->assertSame(['Ringkasan', 'Uang Masuk', 'Uang Keluar', 'Saldo Akhir per Akun'], $buku->getSheetNames());

        $ringkasan = $buku->getSheetByName('Ringkasan');
        $this->assertNotNull($ringkasan);
        $this->assertSame('Laporan Kas - Ringkasan', $ringkasan->getCell('A1')->getValue());
        $this->assertStringContainsString('Maret 2027', (string) $ringkasan->getCell('A2')->getValue());
        $this->assertSame('Akun: Semua akun', $ringkasan->getCell('A3')->getValue());
        $this->assertSame('Diunduh 10/03/2027 09:00', $ringkasan->getCell('A4')->getValue());
        $this->assertSame(['Uraian', 'Jumlah'], [$ringkasan->getCell('A6')->getValue(), $ringkasan->getCell('B6')->getValue()]);
        $this->assertSame('A7', $ringkasan->getFreezePane());

        // Saldo awal 1.100.000, masuk 70.000, keluar 30.000, saldo akhir 1.140.000; semuanya angka berformat rupiah.
        $nilai = [];

        foreach (range(7, 11) as $baris) {
            $nilai[$ringkasan->getCell("A{$baris}")->getValue()] = $ringkasan->getCell("B{$baris}")->getValue();
        }

        $this->assertSame(1_100_000, $nilai['Saldo awal']);
        $this->assertSame(70_000, $nilai['Total uang masuk']);
        $this->assertSame(30_000, $nilai['Total uang keluar']);
        $this->assertSame('n', $ringkasan->getCell('B7')->getDataType());
        $this->assertSame(BukuLaporan::FORMAT_RUPIAH, $ringkasan->getCell('B7')->getStyle()->getNumberFormat()->getFormatCode());

        $akun = $buku->getSheetByName('Saldo Akhir per Akun');
        $this->assertNotNull($akun);
        $semua = collect(range(7, 12))->mapWithKeys(fn (int $b): array => [(string) $akun->getCell("A{$b}")->getValue() => $akun->getCell("B{$b}")->getValue()]);
        $this->assertSame(1_070_000, $semua['BSI Sekolah']);
        $this->assertSame(70_000, $semua['Kas Tunai']);
        $this->assertSame(1_140_000, $semua['Uang milik sekolah']);
    }

    public function test_pdf_kas_terbuka_sebagai_pdf(): void
    {
        $this->isiKas();

        $respons = $this->actingAs($this->bendahara)->get(route('laporan-keuangan.unduh', ['jenis' => 'kas', 'format' => 'pdf', 'periode' => 'tahun', 'nilai' => '2027']))->assertOk();

        $this->assertSame('application/pdf', $respons->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $respons->getContent());
    }

    public function test_excel_tabungan_memuat_rekap_dan_saldo_per_kelas(): void
    {
        $respons = $this->actingAs($this->bendahara)->get(route('laporan-keuangan.unduh', ['jenis' => 'tabungan', 'format' => 'xlsx', 'periode' => 'bulan', 'nilai' => '2027-03']))->assertOk();
        $buku = $this->baca($respons->getContent());

        $this->assertSame(['Rekap Periode', 'Saldo per Kelas'], $buku->getSheetNames());
        $this->assertSame('Periode: Maret 2027 (01/03/2027 sampai 31/03/2027)', $buku->getSheetByName('Rekap Periode')->getCell('A2')->getValue());
        $rekap = $buku->getSheetByName('Rekap Periode');
        $uraian = collect(range(6, 12))->map(fn (int $b): mixed => $rekap->getCell("A{$b}")->getValue())->all();
        $this->assertSame('Saldo awal periode', $uraian[0]);
        $this->assertContains('Saldo akhir', $uraian);
    }

    public function test_excel_tunggakan_sama_dengan_hitungan_manual_dan_tanggal_sebagai_tanggal(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $a1 = $this->buatKelas($tahun, 'A1');
        $aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->tempatkan($aisyah, $a1, '2026-07-12');
        $this->buatTagihanUji($aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP Februari', 'nominal' => 160_000, 'jatuh_tempo' => '2027-02-28']);
        $sebagian = $this->buatTagihanUji($aisyah, KodeJenisTagihan::UangPangkal, ['nama' => 'Uang pangkal', 'nominal' => 500_000, 'jatuh_tempo' => '2027-01-31']);
        $this->bayarUji($sebagian, 200_000);
        $this->buatTagihanUji($bima, KodeJenisTagihan::Spp, ['nama' => 'SPP Maret', 'nominal' => 160_000, 'jatuh_tempo' => '2027-03-05']);

        $buku = $this->baca($this->actingAs($this->bendahara)->get(route('laporan-keuangan.unduh', ['jenis' => 'tunggakan', 'format' => 'xlsx']))->assertOk()->getContent());
        $murid = $buku->getSheetByName('Murid Bertunggakan');
        $this->assertNotNull($murid);

        // Judul di baris 6. Aisyah 160.000 + 300.000 = 460.000 (urut terbesar), Bima 160.000, lalu baris Jumlah 620.000.
        $this->assertSame('Aisyah', $murid->getCell('A7')->getValue());
        $this->assertSame(2, $murid->getCell('C7')->getValue());
        $this->assertSame(460_000, $murid->getCell('E7')->getValue());
        $this->assertSame('Bima', $murid->getCell('A8')->getValue());
        $this->assertSame(160_000, $murid->getCell('E8')->getValue());
        $this->assertSame(620_000, $murid->getCell('E9')->getValue());
        $this->assertSame('dd/mm/yyyy', $murid->getCell('D7')->getStyle()->getNumberFormat()->getFormatCode());
        $this->assertSame('n', $murid->getCell('D7')->getDataType());

        // Saringan kelas membatasi daftar murid.
        $terbatas = $this->baca($this->actingAs($this->bendahara)->get(route('laporan-keuangan.unduh', ['jenis' => 'tunggakan', 'format' => 'xlsx', 'kelas' => $a1->id]))->getContent());
        $this->assertSame('Kelas: A1', $terbatas->getSheetByName('Murid Bertunggakan')->getCell('A3')->getValue());
        $this->assertSame('Aisyah', $terbatas->getSheetByName('Murid Bertunggakan')->getCell('A7')->getValue());
        $this->assertNotSame('Bima', $terbatas->getSheetByName('Murid Bertunggakan')->getCell('A8')->getValue());
    }

    public function test_jenis_atau_format_tidak_dikenal_menghasilkan_404(): void
    {
        $this->actingAs($this->bendahara);

        $this->get('/unduh/laporan-keuangan/ngawur/xlsx')->assertNotFound();
        $this->get('/unduh/laporan-keuangan/kas/docx')->assertNotFound();
    }

    public function test_pilihan_tidak_sah_kembali_ke_bawaan(): void
    {
        $buku = $this->baca($this->actingAs($this->bendahara)->get(route('laporan-keuangan.unduh', ['jenis' => 'kas', 'format' => 'xlsx', 'bulan' => 'ngawur', 'akun' => 9999]))->assertOk()->getContent());

        $this->assertStringContainsString('Maret 2027', (string) $buku->getSheetByName('Ringkasan')->getCell('A2')->getValue());
    }

    /**
     * @return array<string, array{PeranBawaan, bool}>
     */
    public static function peran(): array
    {
        return [
            'Admin' => [PeranBawaan::Admin, true],
            'Kepala RA' => [PeranBawaan::KepalaRa, true],
            'Bendahara' => [PeranBawaan::Bendahara, true],
            'Operator' => [PeranBawaan::Operator, false],
            'Guru' => [PeranBawaan::Guru, false],
            'Wali' => [PeranBawaan::Wali, false],
        ];
    }

    #[DataProvider('peran')]
    public function test_hanya_pemegang_izin_laporan_yang_dapat_mengunduh(PeranBawaan $peran, bool $boleh): void
    {
        $this->actingAs(Akun::factory()->berperan($peran)->create());

        foreach (['kas', 'tabungan', 'tunggakan'] as $jenis) {
            $respons = $this->get(route('laporan-keuangan.unduh', ['jenis' => $jenis, 'format' => 'xlsx']));

            $boleh ? $respons->assertOk() : $respons->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('laporan-keuangan.unduh', ['jenis' => 'kas', 'format' => 'xlsx']))->assertRedirect();
    }

    public function test_unduhan_tercatat_di_log(): void
    {
        $this->actingAs($this->bendahara)->get(route('laporan-keuangan.unduh', ['jenis' => 'tabungan', 'format' => 'pdf']))->assertOk();

        $log = LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->latest('id')->firstOrFail();

        $this->assertSame($this->bendahara->id, $log->akun_id);
        $this->assertStringContainsString('Laporan Tabungan (pdf)', $log->keterangan);
    }

    public function test_tombol_unduh_di_tiga_halaman_mengikuti_pilihan(): void
    {
        $this->actingAs($this->bendahara);

        $kas = Livewire::test(LaporanKas::class)->set('data.nilai', '2027-02');
        $kas->assertActionHasUrl('unduhExcel', route('laporan-keuangan.unduh', ['jenis' => 'kas', 'format' => 'xlsx', 'periode' => 'bulan', 'nilai' => '2027-02']));
        $kas->assertActionHasUrl('unduhPdf', route('laporan-keuangan.unduh', ['jenis' => 'kas', 'format' => 'pdf', 'periode' => 'bulan', 'nilai' => '2027-02']));

        Livewire::test(LaporanTabungan::class)->assertActionExists('unduhExcel')->assertActionExists('unduhPdf');
        Livewire::test(RekapTunggakan::class)->assertActionExists('unduhExcel')->assertActionExists('unduhPdf');
    }

    public function test_ringkasan_tunggakan_memuat_total_dan_tabungan_tidak_punya_label_ganda(): void
    {
        $tunggakan = (new BentukLaporan)->tunggakan();
        $this->assertSame(['Tagihan bertunggakan', 'Anak bertunggakan', 'Total tunggakan'], $tunggakan['bagian'][0]['kolom']);

        $tabungan = (new BentukLaporan)->tabungan(PeriodeLaporan::bulanIni());
        $label = array_column($tabungan['bagian'][0]['baris'], 0);
        $this->assertSame($label, array_unique($label));
    }

    public function test_tombol_tabungan_memakai_periode_yang_dipilih(): void
    {
        $this->actingAs($this->bendahara);

        Livewire::test(LaporanTabungan::class)
            ->set('data.periode', 'tahun')
            ->assertActionHasUrl('unduhExcel', route('laporan-keuangan.unduh', ['jenis' => 'tabungan', 'format' => 'xlsx', 'periode' => 'tahun', 'nilai' => '2027']));
    }

    public function test_excel_periode_lebih_dari_sebulan_berkolom_per_bulan_dan_total(): void
    {
        $this->isiKas();

        $buku = $this->baca($this->actingAs($this->bendahara)->get(route('laporan-keuangan.unduh', ['jenis' => 'kas', 'format' => 'xlsx', 'periode' => 'tahun', 'nilai' => '2027']))->assertOk()->getContent());
        $ringkasan = $buku->getSheetByName('Ringkasan');
        $this->assertNotNull($ringkasan);
        $this->assertSame('Periode: Tahun 2027', $ringkasan->getCell('A2')->getValue());

        // Kolom: Uraian, Jan 2027 sampai Des 2027, lalu Total.
        $judul = array_map(fn (string $k): mixed => $ringkasan->getCell($k.'6')->getValue(), ['A', 'B', 'D', 'M', 'N']);
        $this->assertSame(['Uraian', 'Jan 2027', 'Mar 2027', 'Des 2027', 'Total'], $judul);

        $baris = collect(range(7, 12))->mapWithKeys(fn (int $b): array => [(string) $ringkasan->getCell("A{$b}")->getValue() => $b]);
        // Saldo awal Total = bulan pertama, saldo akhir Total = bulan terakhir, masuk dan keluar dijumlah.
        $this->assertSame(1_100_000, $ringkasan->getCell('N'.$baris['Saldo awal'])->getValue());
        $this->assertSame(70_000, $ringkasan->getCell('D'.$baris['Total uang masuk'])->getValue());
        $this->assertSame(0, $ringkasan->getCell('B'.$baris['Total uang masuk'])->getValue());
        $this->assertSame(70_000, $ringkasan->getCell('N'.$baris['Total uang masuk'])->getValue());
        $this->assertSame(1_140_000, $ringkasan->getCell('N'.$baris['Saldo akhir'])->getValue());
        $this->assertSame(1_140_000, $ringkasan->getCell('M'.$baris['Saldo akhir'])->getValue());

        $masuk = $buku->getSheetByName('Uang Masuk');
        $this->assertNotNull($masuk);
        $this->assertSame(['Infak', 70_000, 70_000], [$masuk->getCell('A7')->getValue(), $masuk->getCell('D7')->getValue(), $masuk->getCell('N7')->getValue()]);

        // Tabungan periode tahun juga berkolom per bulan.
        $tabungan = $this->baca($this->get(route('laporan-keuangan.unduh', ['jenis' => 'tabungan', 'format' => 'xlsx', 'periode' => 'tahun', 'nilai' => '2027']))->assertOk()->getContent());
        $this->assertSame('Total', $tabungan->getSheetByName('Rekap Periode')?->getCell('N5')->getValue());
    }
}
