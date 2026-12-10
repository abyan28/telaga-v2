<?php

namespace App\Notifications\Absensi;

use App\Filament\Pages\Absensi\AbsenSaya;
use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Pengingat untuk pegawai yang sudah absen Masuk tetapi belum Pulang, satu jam setelah jam pulang resmi
 * (alur 10 Koreksi dan alur 12). Tanpa email.
 */
class LupaAbsenPulang extends NotifikasiSistem
{
    public function __construct(public string $jamPulangResmi)
    {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Pengingat absen pulang';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return 'Anda belum absen pulang';
    }

    /**
     * Jam pulang resmi dan apa yang perlu dilakukan.
     */
    public function pesan(): string
    {
        return "Jam pulang hari ini pukul {$this->jamPulangResmi}, tetapi absen pulang Anda belum tercatat. Jika sudah pulang, hubungi Operator untuk koreksi.";
    }

    /**
     * Halaman Absen Saya.
     */
    public function url(): ?string
    {
        return AbsenSaya::getUrl(isAbsolute: false);
    }
}
