<?php

namespace App\Support\Rapor;

/**
 * Ukuran foto lampiran rapor di kotak tetap (arsi 6, PDF rapor): diperkecil tanpa dipotong, lalu dirata tengah.
 */
class KotakFoto
{
    /**
     * Menghitung lebar dan tinggi (mm) foto agar muat di kotak dengan perbandingan sisi tetap.
     *
     * @return array{0: float, 1: float}
     */
    public static function ukuran(int $lebar, int $tinggi, float $kotakLebar, float $kotakTinggi): array
    {
        if ($lebar <= 0 || $tinggi <= 0) {
            return [0.0, 0.0];
        }

        $skala = min($kotakLebar / $lebar, $kotakTinggi / $tinggi);

        return [round($lebar * $skala, 2), round($tinggi * $skala, 2)];
    }
}
