<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status murid (alur 4). Calon sudah diterima tetapi belum mulai bersekolah, Aktif sedang bersekolah,
 * sedangkan Lulus, Pindah, dan Keluar berarti sudah tidak bersekolah di sini.
 */
enum StatusMurid: string implements PilihanIsian
{
    use DenganPilihan;

    case Calon = 'calon';
    case Aktif = 'aktif';
    case Lulus = 'lulus';
    case Pindah = 'pindah';
    case Keluar = 'keluar';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Calon => 'Calon',
            self::Aktif => 'Aktif',
            self::Lulus => 'Lulus',
            self::Pindah => 'Pindah',
            self::Keluar => 'Keluar',
        };
    }

    /**
     * Murid yang sudah tidak bersekolah di sini: Lulus, Pindah, atau Keluar.
     */
    public function sudahTidakBersekolah(): bool
    {
        return in_array($this, [self::Lulus, self::Pindah, self::Keluar], true);
    }

    /**
     * Warna label status di tabel Filament.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Calon => 'warning',
            self::Aktif => 'success',
            self::Lulus => 'info',
            self::Pindah, self::Keluar => 'gray',
        };
    }
}
