<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Cita-cita anak untuk EMIS. Sama dengan EMIS (10 pilihan).
 */
enum CitaCita: string implements PilihanIsian
{
    use DenganPilihan;

    case Pns = 'pns';
    case TniPolri = 'tni_polri';
    case GuruDosen = 'guru_dosen';
    case Dokter = 'dokter';
    case Politikus = 'politikus';
    case Wiraswasta = 'wiraswasta';
    case Seniman = 'seniman';
    case Ilmuwan = 'ilmuwan';
    case Agamawan = 'agamawan';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pns => 'PNS',
            self::TniPolri => 'TNI/Polri',
            self::GuruDosen => 'Guru/Dosen',
            self::Dokter => 'Dokter',
            self::Politikus => 'Politikus',
            self::Wiraswasta => 'Wiraswasta',
            self::Seniman => 'Seniman/Artis',
            self::Ilmuwan => 'Ilmuwan',
            self::Agamawan => 'Agamawan',
            self::Lainnya => 'Lainnya',
        };
    }
}
