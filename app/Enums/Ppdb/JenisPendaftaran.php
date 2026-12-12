<?php

namespace App\Enums\Ppdb;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Jenis pendaftaran (alur 5): PPDB biasa, murid pindahan, dan pendaftaran peralihan untuk anak yang sudah
 * mendaftar di luar sistem sebelum tanggal mulai.
 */
enum JenisPendaftaran: string implements PilihanIsian
{
    use DenganPilihan;

    case Ppdb = 'ppdb';
    case Pindahan = 'pindahan';
    case Peralihan = 'peralihan';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ppdb => 'PPDB',
            self::Pindahan => 'Pindahan',
            self::Peralihan => 'Formulir Kertas',
        };
    }
}
