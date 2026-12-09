<?php

namespace App\Enums\Beranda;

/**
 * Ilustrasi bawaan untuk kartu Pembiasaan Islami (spec 9.5). Gambarnya di komponen `landing.ilustrasi`.
 */
enum GambarPembiasaan: string
{
    case Salam = 'salam';
    case Doa = 'doa';
    case Wudhu = 'wudhu';
    case Kebersihan = 'kebersihan';

    /**
     * Nilai lama yang pernah tersimpan dan ilustrasi penggantinya (Task 11.3: `berbagi` diganti `kebersihan`).
     */
    public const PENGGANTI_LAMA = ['berbagi' => 'kebersihan'];

    /**
     * Nama pilihan di halaman Isi Halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Salam => 'Salam dan salim',
            self::Doa => 'Berdoa',
            self::Wudhu => 'Wudhu dan sholat',
            self::Kebersihan => 'Kebersihan',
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
