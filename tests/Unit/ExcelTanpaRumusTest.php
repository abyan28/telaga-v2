<?php

namespace Tests\Unit;

use App\Filament\Support\Datatable;
use App\Support\Ekspor\BukuEmisMurid;
use App\Support\Ekspor\LembarExcel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use ReflectionMethod;
use Tests\TestCase;
use ZipArchive;

/**
 * Teks yang diketik pengguna (nama, keterangan) tidak boleh menjadi rumus di berkas Excel ekspor (injeksi rumus, temuan T11 Task 10.3).
 */
class ExcelTanpaRumusTest extends TestCase
{
    /** Teks berbahaya yang umum dipakai untuk injeksi rumus. */
    private const TEKS_BERBAHAYA = ['=1+1', '+1+1', '-1+1', '@SUM(1,1)', '=HYPERLINK("http://contoh.test","klik")'];

    /**
     * Isi lembar pertama (xml mentah) dari isi berkas xlsx.
     */
    private function xmlLembar(string $isiXlsx): string
    {
        $jalur = (string) tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($jalur, $isiXlsx);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($jalur));
        $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($jalur);

        return $xml;
    }

    public function test_unduh_datatable_tidak_menulis_teks_berawalan_sama_dengan_sebagai_rumus(): void
    {
        $tulis = new ReflectionMethod(Datatable::class, 'tulisExcel');
        $isi = collect([self::TEKS_BERBAHAYA]);

        ob_start();
        $tulis->invoke(null, ['Nama', 'B', 'C', 'D', 'E'], $isi);
        $xml = $this->xmlLembar((string) ob_get_clean());

        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertStringNotContainsString('<f ', $xml);
    }

    public function test_unduh_datatable_melebarkan_kolom_sesuai_isi(): void
    {
        $tulis = new ReflectionMethod(Datatable::class, 'tulisExcel');

        ob_start();
        $tulis->invoke(null, ['Nama', 'NIS'], collect([['Muhammad Rizky Ramadhan Wijaya Kusuma', '100000000000260001']]));
        $xml = $this->xmlLembar((string) ob_get_clean());

        preg_match_all('/<col [^>]*width="([0-9.]+)"/', $xml, $lebar);

        $this->assertCount(2, $lebar[1]);
        $this->assertGreaterThanOrEqual(38, (float) $lebar[1][0]);
        $this->assertGreaterThanOrEqual(20, (float) $lebar[1][1]);
    }

    public function test_lembar_excel_tidak_menulis_teks_berawalan_rumus_sebagai_rumus(): void
    {
        $buku = new Spreadsheet;
        LembarExcel::tabel($buku->getActiveSheet(), 1, ['Nama', 'B', 'C', 'D', 'E'], [self::TEKS_BERBAHAYA]);
        $xml = $this->xmlLembar(LembarExcel::isi($buku));

        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertStringNotContainsString('<f ', $xml);
    }

    public function test_buku_emis_murid_tidak_menulis_isian_berawalan_sama_dengan_sebagai_rumus(): void
    {
        $buku = new Spreadsheet;
        $tulis = new ReflectionMethod(BukuEmisMurid::class, 'tulisLembar');
        $tulis->invoke(new BukuEmisMurid, $buku->getActiveSheet(), ['Nama', 'B', 'C', 'D', 'E'], [self::TEKS_BERBAHAYA], [], [], []);
        $xml = $this->xmlLembar(LembarExcel::isi($buku));

        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertStringNotContainsString('<f ', $xml);
    }

    public function test_lembar_excel_tetap_menulis_angka_dan_teks_biasa(): void
    {
        $buku = new Spreadsheet;
        LembarExcel::tabel($buku->getActiveSheet(), 1, ['Nama', 'Jumlah', 'Selisih'], [['Aisyah', 15000, '-5']]);
        $lembar = $buku->getActiveSheet();

        $this->assertSame('Aisyah', $lembar->getCell('A2')->getValue());
        $this->assertSame(15000, $lembar->getCell('B2')->getValue());
        $this->assertTrue(is_numeric($lembar->getCell('C2')->getValue()));
    }
}
