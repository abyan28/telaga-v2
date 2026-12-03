<?php

namespace App\Enums\Contracts;

/**
 * Enum yang menjadi pilihan isian (dropdown): daftar kode ke label.
 */
interface PilihanIsian
{
    /**
     * Semua pilihan sebagai pasangan kode dan label.
     *
     * @return array<string, string>
     */
    public static function pilihan(): array;
}
