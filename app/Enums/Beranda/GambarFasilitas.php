<?php

namespace App\Enums\Beranda;

/**
 * Ilustrasi bawaan untuk kartu Fasilitas (spec 9.5). Gambarnya di komponen `landing.ilustrasi`.
 */
enum GambarFasilitas: string
{
    case Kelas = 'kelas';
    case Bermain = 'bermain';
    case Mushola = 'mushola';
    case Kebun = 'kebun';

    /**
     * Nama pilihan di halaman Isi Halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Kelas => 'Ruang kelas',
            self::Bermain => 'Area bermain',
            self::Mushola => 'Mushola',
            self::Kebun => 'Kebun',
        };
    }

    /**
     * Pilihan untuk Select: nilai => nama.
     *
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return array_column(array_map(fn (self $gambar): array => [$gambar->value, $gambar->label()], self::cases()), 1, 0);
    }
}
