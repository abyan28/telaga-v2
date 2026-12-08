<?php

namespace App\Enums\Surat;

/**
 * Ukuran kertas surat (arsi 6). F4 berukuran 215 × 330 mm.
 */
enum UkuranKertas: string
{
    case A4 = 'a4';
    case F4 = 'f4';

    /**
     * Nama yang tampil.
     */
    public function label(): string
    {
        return strtoupper($this->value);
    }

    /**
     * Lebar dan tinggi dalam milimeter.
     *
     * @return array{0: int, 1: int}
     */
    public function milimeter(): array
    {
        return $this === self::A4 ? [210, 297] : [215, 330];
    }

    /**
     * Kotak kertas untuk dompdf, dalam poin.
     *
     * @return array{0: int, 1: int, 2: float, 3: float}
     */
    public function kotakPdf(): array
    {
        [$lebar, $tinggi] = $this->milimeter();

        return [0, 0, round($lebar * 72 / 25.4, 2), round($tinggi * 72 / 25.4, 2)];
    }

    /**
     * Pilihan untuk isian.
     *
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return [self::A4->value => self::A4->label(), self::F4->value => self::F4->label()];
    }
}
