<?php

namespace App\Support\Impor;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Pembantu bersama untuk template impor keuangan (arsi 6, Impor Excel): baris judul, kolom wajib berwarna, format
 * kolom, dropdown dari lembar tersembunyi, lembar petunjuk, dan penyimpanan ke teks .xlsx.
 */
class TemplateExcel
{
    /** Jumlah baris isian yang diberi dropdown dan format kolom. */
    public const BARIS_TERFORMAT = 500;

    /**
     * Menulis baris judul beserta lebar, format, dan warna kolom wajib.
     *
     * @param  list<array{judul: string, lebar: int, wajib?: bool, format?: string}>  $kolom
     */
    public static function judul(Worksheet $lembar, array $kolom): void
    {
        $akhir = self::BARIS_TERFORMAT + 1;

        foreach ($kolom as $i => $satu) {
            $huruf = Coordinate::stringFromColumnIndex($i + 1);
            $lembar->setCellValue([$i + 1, 1], $satu['judul']);
            $lembar->getColumnDimension($huruf)->setWidth($satu['lebar']);

            if (isset($satu['format'])) {
                $lembar->getStyle("{$huruf}2:{$huruf}{$akhir}")->getNumberFormat()->setFormatCode($satu['format']);
            }
        }

        $ujung = Coordinate::stringFromColumnIndex(count($kolom));
        $lembar->getStyle("A1:{$ujung}1")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9EAD3']],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        foreach ($kolom as $i => $satu) {
            if ($satu['wajib'] ?? false) {
                $lembar->getStyle(Coordinate::stringFromColumnIndex($i + 1).'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F9CB9C');
            }
        }

        $lembar->freezePane('A2');
    }

    /**
     * Menulis satu daftar pilihan ke kolom `$kolom` lembar tersembunyi dan memasang dropdown-nya di kolom `$hurufData`.
     *
     * @param  list<string>  $pilihan
     */
    public static function dropdown(Worksheet $data, Worksheet $sumber, int $kolom, string $hurufData, array $pilihan): void
    {
        if ($pilihan === []) {
            return;
        }

        foreach ($pilihan as $baris => $nilai) {
            $sumber->setCellValue([$kolom, $baris + 1], $nilai);
        }

        $hurufSumber = Coordinate::stringFromColumnIndex($kolom);
        $jumlah = count($pilihan);
        $validasi = new DataValidation;
        $validasi->setType(DataValidation::TYPE_LIST);
        $validasi->setErrorStyle(DataValidation::STYLE_STOP);
        $validasi->setAllowBlank(true);
        $validasi->setShowDropDown(false);
        $validasi->setShowErrorMessage(true);
        $validasi->setErrorTitle('Pilihan tidak dikenal');
        $validasi->setError('Pilih salah satu dari daftar.');
        $validasi->setFormula1("'{$sumber->getTitle()}'!\${$hurufSumber}\$1:\${$hurufSumber}\${$jumlah}");
        $data->setDataValidation("{$hurufData}2:{$hurufData}".(self::BARIS_TERFORMAT + 1), $validasi);
    }

    /**
     * Menulis lembar petunjuk: judul tebal lalu satu paragraf per baris.
     *
     * @param  list<string>  $baris
     */
    public static function petunjuk(Worksheet $lembar, string $judul, array $baris): void
    {
        $lembar->setCellValue('A1', $judul);
        $lembar->getStyle('A1')->getFont()->setBold(true);

        foreach ($baris as $i => $teks) {
            $lembar->setCellValue([1, $i + 3], $teks);
            $lembar->getStyle('A'.($i + 3))->getAlignment()->setWrapText(true);
        }

        $lembar->getColumnDimension('A')->setWidth(120);
    }

    /**
     * Menyimpan buku kerja menjadi isi berkas .xlsx.
     */
    public static function simpan(Spreadsheet $buku): string
    {
        $buku->setActiveSheetIndex(0);
        $jalur = tempnam(sys_get_temp_dir(), 'tmplimpor');
        (new Xlsx($buku))->save($jalur);
        $isi = (string) file_get_contents($jalur);
        @unlink($jalur);
        $buku->disconnectWorksheets();

        return $isi;
    }
}
