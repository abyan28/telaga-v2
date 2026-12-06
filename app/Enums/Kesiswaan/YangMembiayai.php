<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Siapa yang membiayai sekolah anak. Sama dengan EMIS (4 pilihan).
 */
enum YangMembiayai: string implements PilihanIsian
{
    use DenganPilihan;

    case OrangTua = 'orang_tua';
    case Wali = 'wali';
    case Sendiri = 'sendiri';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::OrangTua => 'Orang Tua',
            self::Wali => 'Wali/Orang Tua Asuh',
            self::Sendiri => 'Tanggungan Sendiri',
            self::Lainnya => 'Lainnya',
        };
    }
}
