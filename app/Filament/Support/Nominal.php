<?php

namespace App\Filament\Support;

use Filament\Support\RawJs;

/**
 * Isian nominal rupiah di panel staf (Task 14.4): kotak teks bertitik ribuan (150.000) tanpa tombol naik turun.
 * Yang dikirim ke server tetap bilangan bulat, karena titiknya dibuang lewat stripCharacters('.').
 * Dipasang pada isian berawalan "Rp": ->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH).
 * Batas minValue dan maxValue diperiksa di peramban oleh resources/js/isian.js (pesan Indonesia) dan di server.
 */
class Nominal
{
    /** Karakter pemisah ribuan yang dibuang sebelum nilai dibaca server. */
    public const PEMISAH = '.';

    /**
     * Topeng uang Alpine: titik sebagai pemisah ribuan, koma sebagai desimal, tanpa angka di belakang koma.
     */
    public static function topeng(): RawJs
    {
        return RawJs::make("\$money(\$input, ',', '.', 0)");
    }
}
