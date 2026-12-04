<?php

namespace App\Enums\Ppdb;

/**
 * Kode tiga jenis dokumen bawaan (alur 5, Periode PPDB; db jenis_dokumen). Foto anak disalin menjadi foto murid
 * saat pendaftaran diterima. Jenis tambahan buatan Operator memakai kode yang dibuat dari namanya.
 */
enum KodeJenisDokumen: string
{
    case KartuKeluarga = 'kartu_keluarga';
    case AktaKelahiran = 'akta_kelahiran';
    case FotoAnak = 'foto_anak';

    /**
     * Nama awal jenis bawaan. Operator boleh mengubahnya.
     */
    public function nama(): string
    {
        return match ($this) {
            self::KartuKeluarga => 'Kartu Keluarga',
            self::AktaKelahiran => 'Akta Kelahiran',
            self::FotoAnak => 'Foto Anak',
        };
    }
}
