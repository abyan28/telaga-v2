<?php

namespace App\Support\Absensi;

/**
 * Jarak antara dua koordinat dengan rumus haversine (arsi 7).
 */
class JarakLokasi
{
    /** Jari-jari bumi rata-rata dalam meter. */
    private const JARI_BUMI = 6_371_000;

    /**
     * Jarak dalam meter antara dua titik (lintang dan bujur dalam derajat).
     */
    public static function meter(float $lintang1, float $bujur1, float $lintang2, float $bujur2): float
    {
        $selisihLintang = deg2rad($lintang2 - $lintang1);
        $selisihBujur = deg2rad($bujur2 - $bujur1);
        $a = sin($selisihLintang / 2) ** 2 + cos(deg2rad($lintang1)) * cos(deg2rad($lintang2)) * sin($selisihBujur / 2) ** 2;

        return 2 * self::JARI_BUMI * asin(min(1.0, sqrt($a)));
    }
}
