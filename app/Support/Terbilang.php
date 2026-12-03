<?php

namespace App\Support;

/**
 * Penulisan bilangan bulat dengan huruf berbahasa Indonesia, misalnya untuk jumlah di kuitansi (arsi 6, PDF lain).
 */
class Terbilang
{
    private const SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    /**
     * Nominal rupiah dengan huruf, berawalan huruf kapital: "Satu juta tiga ratus ribu rupiah".
     */
    public static function rupiah(int $nominal): string
    {
        return ucfirst(self::angka($nominal)).' rupiah';
    }

    /**
     * Bilangan bulat dengan huruf kecil semua. Bilangan negatif diawali "minus".
     */
    public static function angka(int $nilai): string
    {
        if ($nilai === 0) {
            return 'nol';
        }

        if ($nilai < 0) {
            return 'minus '.self::angka(abs($nilai));
        }

        return trim(preg_replace('/\s+/', ' ', self::susun($nilai)) ?? '');
    }

    /**
     * Penyusun berulang untuk bilangan lebih dari nol.
     */
    private static function susun(int $n): string
    {
        return match (true) {
            $n < 12 => self::SATUAN[$n],
            $n < 20 => self::SATUAN[$n - 10].' belas',
            $n < 100 => self::SATUAN[intdiv($n, 10)].' puluh '.self::susun($n % 10),
            $n < 200 => 'seratus '.self::susun($n - 100),
            $n < 1_000 => self::SATUAN[intdiv($n, 100)].' ratus '.self::susun($n % 100),
            $n < 2_000 => 'seribu '.self::susun($n - 1_000),
            $n < 1_000_000 => self::susun(intdiv($n, 1_000)).' ribu '.self::susun($n % 1_000),
            $n < 1_000_000_000 => self::susun(intdiv($n, 1_000_000)).' juta '.self::susun($n % 1_000_000),
            $n < 1_000_000_000_000 => self::susun(intdiv($n, 1_000_000_000)).' miliar '.self::susun($n % 1_000_000_000),
            default => self::susun(intdiv($n, 1_000_000_000_000)).' triliun '.self::susun($n % 1_000_000_000_000),
        };
    }
}
