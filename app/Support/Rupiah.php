<?php

namespace App\Support;

/**
 * Penulisan nominal uang untuk pengguna: "Rp1.300.000" (bilangan bulat rupiah, db Tipe data).
 */
class Rupiah
{
    /**
     * Nominal sebagai teks rupiah dengan pemisah ribuan titik. Kosong menjadi tanda strip.
     */
    public static function format(?int $nominal): string
    {
        if ($nominal === null) {
            return '-';
        }

        return ($nominal < 0 ? '-' : '').'Rp'.number_format(abs($nominal), 0, ',', '.');
    }
}
