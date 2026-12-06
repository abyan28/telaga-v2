<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Pekerjaan utama orang tua dan wali. Sama dengan EMIS (18 pilihan). Pekerjaan di luar daftar dipilih sebagai Lainnya dan diketik di kolom pekerjaan lainnya.
 */
enum PekerjaanOrangTua: string implements PilihanIsian
{
    use DenganPilihan;

    case TidakBekerja = 'tidak_bekerja';
    case Pensiunan = 'pensiunan';
    case Pns = 'pns';
    case TniPolisi = 'tni_polisi';
    case GuruDosen = 'guru_dosen';
    case PegawaiSwasta = 'pegawai_swasta';
    case Wiraswasta = 'wiraswasta';
    case Hukum = 'hukum';
    case Seniman = 'seniman';
    case Kesehatan = 'kesehatan';
    case Penerbang = 'penerbang';
    case Pedagang = 'pedagang';
    case PetaniPeternak = 'petani_peternak';
    case Nelayan = 'nelayan';
    case Buruh = 'buruh';
    case Sopir = 'sopir';
    case Politikus = 'politikus';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::TidakBekerja => 'Tidak Bekerja',
            self::Pensiunan => 'Pensiunan',
            self::Pns => 'PNS',
            self::TniPolisi => 'TNI/Polisi',
            self::GuruDosen => 'Guru/Dosen',
            self::PegawaiSwasta => 'Pegawai Swasta',
            self::Wiraswasta => 'Wiraswasta',
            self::Hukum => 'Pengacara/Jaksa/Hakim/Notaris',
            self::Seniman => 'Seniman/Pelukis/Artis/Sejenis',
            self::Kesehatan => 'Dokter/Bidan/Perawat',
            self::Penerbang => 'Pilot/Pramugara',
            self::Pedagang => 'Pedagang',
            self::PetaniPeternak => 'Petani/Peternak',
            self::Nelayan => 'Nelayan',
            self::Buruh => 'Buruh (Tani/Pabrik/Bangunan)',
            self::Sopir => 'Sopir/Masinis/Kondektur',
            self::Politikus => 'Politikus',
            self::Lainnya => 'Lainnya',
        };
    }
}
