<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Disabilitas anak untuk EMIS. Sama dengan EMIS (8 pilihan, bawaan Tidak Ada).
 */
enum Disabilitas: string implements PilihanIsian
{
    use DenganPilihan;

    case TidakAda = 'tidak_ada';
    case TunaNetra = 'tuna_netra';
    case TunaRungu = 'tuna_rungu';
    case TunaWicara = 'tuna_wicara';
    case TunaDaksa = 'tuna_daksa';
    case TunaGrahita = 'tuna_grahita';
    case TunaLaras = 'tuna_laras';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::TidakAda => 'Tidak Ada',
            self::TunaNetra => 'Tuna Netra',
            self::TunaRungu => 'Tuna Rungu',
            self::TunaWicara => 'Tuna Wicara',
            self::TunaDaksa => 'Tuna Daksa',
            self::TunaGrahita => 'Tuna Grahita',
            self::TunaLaras => 'Tuna Laras',
            self::Lainnya => 'Lainnya',
        };
    }
}
