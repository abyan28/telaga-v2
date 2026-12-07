<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Alat transportasi anak ke sekolah. Sama dengan EMIS (12 pilihan, urutannya mengikuti EMIS).
 */
enum Transportasi: string implements PilihanIsian
{
    use DenganPilihan;

    case JalanKaki = 'jalan_kaki';
    case Sepeda = 'sepeda';
    case SepedaMotor = 'sepeda_motor';
    case MobilPribadi = 'mobil_pribadi';
    case AntarJemput = 'antar_jemput';
    case AngkutanUmum = 'angkutan_umum';
    case Perahu = 'perahu';
    case KendaraanPribadi = 'kendaraan_pribadi';
    case KeretaApi = 'kereta_api';
    case Ojek = 'ojek';
    case Andong = 'andong';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::JalanKaki => 'Jalan Kaki',
            self::Sepeda => 'Sepeda',
            self::SepedaMotor => 'Sepeda Motor',
            self::MobilPribadi => 'Mobil Pribadi',
            self::AntarJemput => 'Antar Jemput Sekolah',
            self::AngkutanUmum => 'Angkutan Umum',
            self::Perahu => 'Perahu/Sampan',
            self::Lainnya => 'Lainnya',
            self::KendaraanPribadi => 'Kendaraan Pribadi',
            self::KeretaApi => 'Kereta Api',
            self::Ojek => 'Ojek',
            self::Andong => 'Andong/Bendi/Sado/Dokar/Delman/Becak',
        };
    }
}
