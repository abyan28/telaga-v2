<?php

namespace App\Enums\Sistem;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status kepegawaian guru dan staf di profil pegawai (db profil_pegawai).
 */
enum StatusKepegawaian: string implements PilihanIsian
{
    use DenganPilihan;

    case Gty = 'gty';
    case Gtt = 'gtt';
    case Pns = 'pns';
    case Pppk = 'pppk';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Gty => 'GTY (Guru Tetap Yayasan)',
            self::Gtt => 'GTT (Guru Tidak Tetap)',
            self::Pns => 'PNS',
            self::Pppk => 'PPPK',
            self::Lainnya => 'Lainnya',
        };
    }
}
