<?php

namespace App\Enums\Rapor;

/**
 * Hasil pemeriksaan satu bagian badan di buku induk (alur 9, Buku induk).
 */
enum KondisiKesehatan: string
{
    case Baik = 'baik';
    case Cukup = 'cukup';
    case Kurang = 'kurang';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Pilihan untuk isian.
     *
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return array_column(array_map(fn (self $satu): array => ['nilai' => $satu->value, 'label' => $satu->label()], self::cases()), 'label', 'nilai');
    }
}
