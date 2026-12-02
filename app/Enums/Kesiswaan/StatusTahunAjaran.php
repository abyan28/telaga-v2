<?php

namespace App\Enums\Kesiswaan;

/**
 * Status tahun ajaran (alur 4). Hanya satu tahun ajaran yang boleh Aktif.
 * Tahun yang Selesai dikunci: kelas, penugasan guru, dan data akademik lain tidak dapat diubah.
 */
enum StatusTahunAjaran: string
{
    case Disiapkan = 'disiapkan';
    case Aktif = 'aktif';
    case Selesai = 'selesai';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Disiapkan => 'Disiapkan',
            self::Aktif => 'Aktif',
            self::Selesai => 'Selesai',
        };
    }
}
