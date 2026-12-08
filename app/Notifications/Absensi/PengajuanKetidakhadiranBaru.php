<?php

namespace App\Notifications\Absensi;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar pengajuan ketidakhadiran pegawai baru, untuk pemroses pengajuan (alur 10 dan 12). Tanpa email.
 */
class PengajuanKetidakhadiranBaru extends NotifikasiSistem
{
    public function __construct(
        public string $namaPegawai,
        public string $jenis,
        public string $rentang,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Pengajuan ketidakhadiran baru';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return "Pengajuan {$this->jenis} dari {$this->namaPegawai}";
    }

    /**
     * Pegawai, jenis, dan tanggalnya.
     */
    public function pesan(): string
    {
        return "{$this->namaPegawai} mengajukan {$this->jenis} pada {$this->rentang}. Proses di halaman Pengajuan Ketidakhadiran.";
    }

    /**
     * Halaman daftar pengajuan.
     */
    public function url(): ?string
    {
        return route('filament.staf.resources.pengajuan-ketidakhadiran.index', absolute: false);
    }
}
