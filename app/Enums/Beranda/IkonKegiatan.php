<?php

namespace App\Enums\Beranda;

/**
 * Ikon Lucide yang dapat dipilih untuk ubin Kegiatan Belajar (spec 9.5).
 */
enum IkonKegiatan: string
{
    case Buku = 'book-open';
    case Musik = 'music';
    case Palet = 'palette';
    case Puzzle = 'puzzle';
    case Jejak = 'footprints';
    case Daun = 'leaf';
    case Hitung = 'calculator';
    case Berbagi = 'heart-handshake';
    case Bintang = 'star';
    case Matahari = 'sun';

    /**
     * Nama pilihan di halaman Isi Halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Buku => 'Buku',
            self::Musik => 'Musik',
            self::Palet => 'Palet warna',
            self::Puzzle => 'Puzzle',
            self::Jejak => 'Jejak kaki',
            self::Daun => 'Daun',
            self::Hitung => 'Kalkulator',
            self::Berbagi => 'Tangan berbagi',
            self::Bintang => 'Bintang',
            self::Matahari => 'Matahari',
        };
    }

    /**
     * Pilihan untuk Select: nilai => nama.
     *
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return array_column(array_map(fn (self $ikon): array => [$ikon->value, $ikon->label()], self::cases()), 1, 0);
    }
}
