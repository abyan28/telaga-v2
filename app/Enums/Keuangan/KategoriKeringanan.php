<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Kategori alasan keringanan per murid (spec 11.14). Hanya terlihat staf, tidak pernah dikirim ke portal wali.
 */
enum KategoriKeringanan: string implements PilihanIsian
{
    use DenganPilihan;

    case AnakPegawai = 'anak_pegawai';
    case Yatim = 'yatim';
    case Piatu = 'piatu';
    case YatimPiatu = 'yatim_piatu';
    case KurangMampu = 'kurang_mampu';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman staf.
     */
    public function label(): string
    {
        return match ($this) {
            self::AnakPegawai => 'Anak pegawai',
            self::Yatim => 'Yatim',
            self::Piatu => 'Piatu',
            self::YatimPiatu => 'Yatim piatu',
            self::KurangMampu => 'Kurang mampu',
            self::Lainnya => 'Lainnya',
        };
    }
}
