<?php

namespace App\Support\Surat;

use Carbon\CarbonInterface;

/**
 * Menyusun nomor surat dari format di pengaturan (alur 11, Nomor surat).
 */
class NomorSurat
{
    private const ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /**
     * Kunci penghitung nomor urut. Tahun ajarannya dihitung dari tanggal terbit, sehingga mulai lagi setiap 1 Juli.
     */
    public static function kunciUrut(CarbonInterface $tanggal): string
    {
        $awal = $tanggal->month >= 7 ? $tanggal->year : $tanggal->year - 1;

        return 'surat:'.$awal.'/'.($awal + 1);
    }

    /**
     * Mengisi format: nomor urut tiga digit, kode jenis, bulan Romawi, dan tahun kalender.
     */
    public static function susun(string $format, int $urut, string $kode, CarbonInterface $tanggal): string
    {
        return strtr($format, [
            '{urut}' => str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
            '{kode}' => $kode,
            '{bulan}' => self::ROMAWI[$tanggal->month],
            '{tahun}' => (string) $tanggal->year,
        ]);
    }
}
