<?php

namespace Tests\Unit;

use App\Support\Ekspor\PengikatNilaiAman;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Pengikat nilai Excel yang menolak rumus dari isian pengguna (spec 10.1).
 */
class PengikatNilaiAmanTest extends TestCase
{
    public function test_teks_berawalan_sama_dengan_disimpan_sebagai_teks(): void
    {
        $lembar = PengikatNilaiAman::bukuBaru()->getActiveSheet();
        $lembar->setCellValue('A1', '=1+1');
        $lembar->setCellValue('A2', '=HYPERLINK("http://contoh.test")');

        $this->assertSame(DataType::TYPE_STRING, $lembar->getCell('A1')->getDataType());
        $this->assertSame('=1+1', $lembar->getCell('A1')->getCalculatedValue());
        $this->assertSame(DataType::TYPE_STRING, $lembar->getCell('A2')->getDataType());
    }

    public function test_nilai_lain_mengikuti_pengikat_bawaan(): void
    {
        $lembar = PengikatNilaiAman::bukuBaru()->getActiveSheet();
        $lembar->setCellValue('A1', 150000);
        $lembar->setCellValue('A2', 'Aisyah');
        $lembar->setCellValue('A3', true);
        $lembar->setCellValue('A4', '1+1=2');

        $this->assertSame(DataType::TYPE_NUMERIC, $lembar->getCell('A1')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $lembar->getCell('A2')->getDataType());
        $this->assertSame(DataType::TYPE_BOOL, $lembar->getCell('A3')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $lembar->getCell('A4')->getDataType());
    }

    public function test_semua_buku_excel_dibuat_lewat_pengikat_aman(): void
    {
        $pelanggar = [];
        $berkas = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/app'));

        foreach ($berkas as $satu) {
            if ($satu->getExtension() === 'php' && $satu->getFilename() !== 'PengikatNilaiAman.php'
                && preg_match('/new\s+(\\\\?PhpOffice\\\\PhpSpreadsheet\\\\)?Spreadsheet\b/', (string) file_get_contents($satu->getPathname())) === 1) {
                $pelanggar[] = $satu->getFilename();
            }
        }

        $this->assertSame([], $pelanggar, 'Buat buku Excel dengan PengikatNilaiAman::bukuBaru().');
    }
}
