<?php

namespace App\Support\Ekspor;

use Carbon\CarbonInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Pembantu menulis lembar Excel ekspor (arsi 6; spec 5.6): kepala berisi beberapa baris keterangan, tabel dengan baris
 * judul tebal yang dibekukan, dan pengubah buku menjadi isi berkas. Kolom teks (NIK, NUPTK, NIP, nomor telepon) ditulis
 * sebagai teks agar angka nol di depan dan digit panjang tidak berubah, tanggal sebagai tanggal Excel, angka sebagai angka.
 */
class LembarExcel
{
    /**
     * Menulis baris keterangan dari baris 1 ke bawah, lalu satu baris kosong. Mengembalikan nomor baris berikutnya.
     *
     * @param  list<string>  $baris
     */
    public static function kepala(Worksheet $lembar, array $baris): int
    {
        $nomor = 1;

        foreach ($baris as $i => $teks) {
            $lembar->setCellValue([1, $nomor], $teks);

            if ($i === 0) {
                $lembar->getStyle([1, $nomor])->getFont()->setBold(true)->setSize(13);
            }

            $nomor++;
        }

        return $nomor + 1;
    }

    /**
     * Menulis tabel: baris judul di `$barisJudul` (tebal, berwarna, dibekukan), lalu isinya. `$kolomTeks` berisi nomor
     * kolom berbasis nol yang ditulis sebagai teks. Nilai tanggal (Carbon) otomatis menjadi tanggal Excel. `$formatKolom`
     * memberi kode format angka per kolom (misalnya rupiah), dan `$akhirTebal` menebalkan baris terakhir (baris Jumlah).
     *
     * @param  list<string>  $judul
     * @param  list<list<mixed>>  $baris
     * @param  list<int>  $kolomTeks
     * @param  array<int, string>  $formatKolom
     */
    public static function tabel(Worksheet $lembar, int $barisJudul, array $judul, array $baris, array $kolomTeks = [], array $formatKolom = [], bool $akhirTebal = false): void
    {
        $akhir = Coordinate::stringFromColumnIndex(max(count($judul), 1));

        foreach ($judul as $i => $teks) {
            $lembar->setCellValue([$i + 1, $barisJudul], $teks);
            $lembar->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setAutoSize(true);
        }

        $lembar->getStyle("A{$barisJudul}:{$akhir}{$barisJudul}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9EAD3']],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $lembar->freezePane('A'.($barisJudul + 1));

        foreach ($baris as $b => $isi) {
            foreach ($isi as $k => $nilai) {
                if ($nilai === null || $nilai === '') {
                    continue;
                }

                $sel = Coordinate::stringFromColumnIndex($k + 1).($barisJudul + 1 + $b);

                if ($nilai instanceof CarbonInterface) {
                    $lembar->setCellValue($sel, Date::PHPToExcel($nilai));
                    $lembar->getStyle($sel)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                } elseif (in_array($k, $kolomTeks, true)) {
                    $lembar->setCellValueExplicit($sel, (string) $nilai, DataType::TYPE_STRING);
                    $lembar->getStyle($sel)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                } elseif (is_string($nilai) && str_starts_with($nilai, '=')) {
                    // Isian pengguna berawalan `=` ditulis sebagai teks agar tidak menjadi rumus Excel (injeksi rumus).
                    $lembar->setCellValueExplicit($sel, $nilai, DataType::TYPE_STRING);
                } else {
                    $lembar->setCellValue($sel, $nilai);

                    if (isset($formatKolom[$k]) && is_numeric($nilai)) {
                        $lembar->getStyle($sel)->getNumberFormat()->setFormatCode($formatKolom[$k]);
                    }
                }
            }
        }

        if ($akhirTebal && $baris !== []) {
            $terakhir = $barisJudul + count($baris);
            $lembar->getStyle("A{$terakhir}:{$akhir}{$terakhir}")->getFont()->setBold(true);
        }
    }

    /**
     * Isi berkas .xlsx dari buku kerja. Buku dilepaskan dari memori setelahnya.
     */
    public static function isi(Spreadsheet $buku): string
    {
        $jalur = (string) tempnam(sys_get_temp_dir(), 'telaga');
        (new Xlsx($buku))->save($jalur);
        $isi = (string) file_get_contents($jalur);
        @unlink($jalur);
        $buku->disconnectWorksheets();

        return $isi;
    }
}
