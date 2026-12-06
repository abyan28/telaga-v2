<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Kebutuhan khusus anak untuk EMIS. Sama dengan EMIS (6 pilihan, bawaan Tidak Ada).
 */
enum KebutuhanKhusus: string implements PilihanIsian
{
    use DenganPilihan;

    case TidakAda = 'tidak_ada';
    case LambanBelajar = 'lamban_belajar';
    case KesulitanBelajar = 'kesulitan_belajar';
    case GangguanKomunikasi = 'gangguan_komunikasi';
    case Berbakat = 'berbakat';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::TidakAda => 'Tidak Ada',
            self::LambanBelajar => 'Lamban Belajar',
            self::KesulitanBelajar => 'Kesulitan Belajar spesifik',
            self::GangguanKomunikasi => 'Gangguan komunikasi',
            self::Berbakat => 'Berbakat/memiliki kemampuan dan kecerdasan luar biasa',
            self::Lainnya => 'Lainnya',
        };
    }
}
