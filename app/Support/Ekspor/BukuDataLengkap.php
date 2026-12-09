<?php

namespace App\Support\Ekspor;

use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Menyusun buku Excel "Unduh data lengkap" dari lembar-lembar `DataLengkap` (Task 11.6), dan mengubah nilai model
 * (enum, tanggal, daftar, ya/tidak) menjadi nilai sel yang terbaca pengguna.
 *
 * @phpstan-import-type Lembar from DataLengkap
 */
class BukuDataLengkap
{
    /**
     * Buku dari lembar-lembar. Setiap lembar diawali satu baris judul berisi nama berkas dan waktu unduh.
     *
     * @param  list<Lembar>  $lembar
     */
    public function susun(array $lembar, string $judul, CarbonInterface $waktu): Spreadsheet
    {
        $buku = PengikatNilaiAman::bukuBaru();
        $buku->getProperties()->setTitle($judul)->setCreator('TELAGA');
        $buku->removeSheetByIndex(0);

        foreach ($lembar as $satu) {
            $sheet = $buku->createSheet();
            // Excel melarang \ / ? * [ ] : di nama lembar dan membatasinya 31 huruf.
            $sheet->setTitle(mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], '-', $satu['nama']), 0, 31));

            $barisJudul = LembarExcel::kepala($sheet, [$judul.' - '.$satu['nama'], 'Diunduh '.$waktu->format('d/m/Y H:i')]);
            LembarExcel::tabel($sheet, $barisJudul, $satu['judul'], $satu['baris'], $satu['kolomTeks'] ?? []);
        }

        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    /**
     * Nilai sel dari nilai model: enum menjadi labelnya, ya/tidak untuk boolean, daftar dipisah koma, tanggal murni
     * tetap tanggal Excel dan waktu menjadi teks `d/m/Y H:i`.
     */
    public static function nilai(mixed $nilai): mixed
    {
        return match (true) {
            $nilai === null => null,
            $nilai instanceof BackedEnum => method_exists($nilai, 'label') ? $nilai->label() : $nilai->value,
            is_bool($nilai) => $nilai ? 'Ya' : 'Tidak',
            $nilai instanceof CarbonInterface => $nilai->format('H:i:s') === '00:00:00' ? $nilai->copy()->startOfDay() : $nilai->format('d/m/Y H:i'),
            $nilai instanceof Collection => implode(', ', array_map(fn (mixed $butir): string => (string) self::nilai($butir), $nilai->all())),
            is_array($nilai) => implode(', ', array_map(fn (mixed $butir): string => (string) self::nilai($butir), $nilai)),
            default => $nilai,
        };
    }
}
