<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Alasan murid Pindah atau Keluar (alur 4). Mengikuti EMIS tanpa Menikah dan Pelanggaran disiplin (keputusan pemilik projek, 2026-12-06).
 */
enum AlasanKeluar: string implements PilihanIsian
{
    use DenganPilihan;

    case KendalaEkonomi = 'kendala_ekonomi';
    case KendalaAkademik = 'kendala_akademik';
    case Sakit = 'sakit';
    case IkutPindahOrangTua = 'ikut_pindah_orang_tua';
    case KurangPerhatianOrangTua = 'kurang_perhatian_orang_tua';
    case PengaruhLingkungan = 'pengaruh_lingkungan';
    case HilangTanpaKabar = 'hilang_tanpa_kabar';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::KendalaEkonomi => 'Kendala ekonomi',
            self::KendalaAkademik => 'Kendala akademik',
            self::Sakit => 'Sakit',
            self::IkutPindahOrangTua => 'Ikut pindah orang tua',
            self::KurangPerhatianOrangTua => 'Kurang perhatian orang tua',
            self::PengaruhLingkungan => 'Pengaruh teman atau lingkungan',
            self::HilangTanpaKabar => 'Hilang atau tidak ada kabar',
            self::Lainnya => 'Lainnya',
        };
    }
}
