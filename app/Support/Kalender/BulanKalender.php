<?php

namespace App\Support\Kalender;

use Illuminate\Support\Carbon;

/**
 * Bantuan bulan untuk kalender bulanan (Task 14.19): membaca "Y-m" dengan aman dan menggeser bulan dalam batas.
 */
final class BulanKalender
{
    /** Batas tahun yang dapat dibuka, agar nilai kiriman peramban tidak menghasilkan bulan aneh. */
    public const TAHUN_PALING_AWAL = 2000;

    public const TAHUN_PALING_AKHIR = 2100;

    /**
     * Awal bulan dari teks "Y-m". Teks yang bukan bulan sah menjadi bulan ini.
     */
    public static function awal(?string $nilai): Carbon
    {
        if ($nilai !== null && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $nilai, $cocok) === 1
            && (int) $cocok[1] >= self::TAHUN_PALING_AWAL && (int) $cocok[1] <= self::TAHUN_PALING_AKHIR) {
            return Carbon::parse($nilai.'-01')->startOfDay();
        }

        return today()->startOfMonth();
    }

    /**
     * Teks "Y-m" hasil menggeser `$nilai` sebanyak `$arah` bulan. Arah 0 berarti bulan ini. Hasil dipotong ke `$min`
     * dan `$maks` (teks "Y-m") bila diberikan.
     */
    public static function geser(?string $nilai, int $arah, ?string $min = null, ?string $maks = null): string
    {
        $hasil = $arah === 0 ? today()->startOfMonth() : self::awal($nilai)->addMonthsNoOverflow(max(-1, min(1, $arah)));
        $teks = $hasil->format('Y-m');

        if ($maks !== null && $teks > $maks) {
            $teks = $maks;
        }

        if ($min !== null && $teks < $min) {
            $teks = $min;
        }

        return self::awal($teks)->format('Y-m');
    }
}
