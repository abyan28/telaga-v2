<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Dengan siapa anak tinggal. Sama dengan EMIS (10 pilihan).
 */
enum StatusTempatTinggal: string implements PilihanIsian
{
    use DenganPilihan;

    case AyahKandung = 'ayah_kandung';
    case IbuKandung = 'ibu_kandung';
    case Wali = 'wali';
    case Kerabat = 'kerabat';
    case AsramaMadrasah = 'asrama_madrasah';
    case Kost = 'kost';
    case AsramaPesantren = 'asrama_pesantren';
    case PantiAsuhan = 'panti_asuhan';
    case RumahSinggah = 'rumah_singgah';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::AyahKandung => 'Tinggal dengan Ayah Kandung',
            self::IbuKandung => 'Tinggal dengan Ibu Kandung',
            self::Wali => 'Tinggal dengan Wali',
            self::Kerabat => 'Ikut Saudara/Kerabat',
            self::AsramaMadrasah => 'Asrama Madrasah',
            self::Kost => 'Kontrak/Kost',
            self::AsramaPesantren => 'Tinggal di Asrama Pesantren',
            self::PantiAsuhan => 'Panti Asuhan',
            self::RumahSinggah => 'Rumah Singgah',
            self::Lainnya => 'Lainnya',
        };
    }
}
