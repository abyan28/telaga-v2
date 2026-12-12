<?php

namespace App\Enums\Sistem;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status kepegawaian guru dan staf di data pegawai (db pegawai).
 */
enum StatusKepegawaian: string implements PilihanIsian
{
    use DenganPilihan;

    case Gty = 'gty';
    case Gtt = 'gtt';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Gty => 'GTY/PTY (Guru/Pegawai Tetap Yayasan)',
            self::Gtt => 'GTT/PTT (Guru/Pegawai Tidak Tetap)',
            self::Lainnya => 'Lainnya',
        };
    }
}
