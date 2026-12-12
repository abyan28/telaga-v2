<?php

namespace App\Enums\Sistem;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Fungsi pegawai menurut EMIS GTK (db pegawai): menentukan lembar di Excel Daftar GTK.
 */
enum FungsiPegawai: string implements PilihanIsian
{
    use DenganPilihan;

    case Guru = 'guru';
    case Tendik = 'tendik';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Guru => 'Guru',
            self::Tendik => 'Tenaga Kependidikan',
        };
    }
}
