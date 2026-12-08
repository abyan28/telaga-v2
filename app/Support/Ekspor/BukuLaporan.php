<?php

namespace App\Support\Ekspor;

use Carbon\CarbonInterface;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Buku Excel laporan keuangan (arsi 6, Ekspor Excel; spec 5.3) dari bentuk tabel `BentukLaporan`. Satu lembar untuk
 * setiap bagian laporan, masing-masing diawali judul laporan, saringan yang dipakai, dan waktu unduh, lalu tabel dengan
 * baris judul yang dibekukan. Rupiah dan jumlah disimpan sebagai angka berformat ribuan, tanggal sebagai tanggal.
 *
 * @phpstan-import-type Laporan from \App\Support\Keuangan\BentukLaporan
 */
class BukuLaporan
{
    /** Format angka Excel untuk rupiah. */
    public const FORMAT_RUPIAH = '"Rp" #,##0';

    /** Format angka Excel untuk jumlah biasa. */
    public const FORMAT_ANGKA = '#,##0';

    /**
     * Menyusun buku dari laporan.
     *
     * @param  Laporan  $laporan
     */
    public function susun(array $laporan, CarbonInterface $waktu): Spreadsheet
    {
        $buku = PengikatNilaiAman::bukuBaru();
        $buku->getProperties()->setTitle($laporan['judul'])->setCreator('TELAGA');
        $buku->removeSheetByIndex(0);

        foreach ($laporan['bagian'] as $bagian) {
            $lembar = $buku->createSheet();
            // Excel melarang \ / ? * [ ] : di nama lembar (mis. "2026/2027"), jadi diganti garis sambung.
            $lembar->setTitle(mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], '-', $bagian['judul']), 0, 31));

            $barisJudul = LembarExcel::kepala($lembar, [
                $laporan['judul'].' - '.$bagian['judul'],
                ...$laporan['saringan'],
                'Diunduh '.$waktu->format('d/m/Y H:i'),
            ]);

            $format = [];

            foreach ($bagian['jenis'] as $i => $jenis) {
                if ($jenis === 'rupiah') {
                    $format[$i] = self::FORMAT_RUPIAH;
                } elseif ($jenis === 'angka') {
                    $format[$i] = self::FORMAT_ANGKA;
                }
            }

            $baris = $bagian['baris'];

            if ($bagian['jumlah'] !== null) {
                $baris[] = $bagian['jumlah'];
            }

            LembarExcel::tabel($lembar, $barisJudul, $bagian['kolom'], $baris, [], $format, $bagian['jumlah'] !== null);
        }

        $buku->setActiveSheetIndex(0);

        return $buku;
    }
}
