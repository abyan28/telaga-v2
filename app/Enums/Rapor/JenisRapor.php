<?php

namespace App\Enums\Rapor;

/**
 * Jenis rapor (alur 9): rapor utama, atau rapor hafalan yang diisi Guru Qiraati.
 */
enum JenisRapor: string
{
    case Utama = 'utama';
    case Hafalan = 'hafalan';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return $this === self::Utama ? 'Rapor' : 'Rapor Hafalan';
    }

    /**
     * Nama untuk dipakai di tengah kalimat: "rapor" atau "rapor hafalan".
     */
    public function sebutan(): string
    {
        return $this === self::Utama ? 'rapor' : 'rapor hafalan';
    }

    /**
     * Sebutan guru yang mengajukan rapor jenis ini.
     */
    public function pengaju(): string
    {
        return $this === self::Utama ? 'wali kelas' : 'Guru Qiraati';
    }
}
