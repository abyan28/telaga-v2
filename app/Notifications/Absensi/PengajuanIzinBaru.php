<?php

namespace App\Notifications\Absensi;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar pengajuan izin atau sakit baru dari wali, untuk wali kelas kelas anak (alur 8 dan 12). Tanpa email.
 */
class PengajuanIzinBaru extends NotifikasiSistem
{
    public function __construct(
        public int $idPengajuan,
        public string $namaAnak,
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
        return 'Pengajuan izin atau sakit baru';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return "Pengajuan {$this->jenis} baru untuk {$this->namaAnak}";
    }

    /**
     * Anak, jenis, dan tanggalnya.
     */
    public function pesan(): string
    {
        return "Wali mengajukan {$this->jenis} untuk {$this->namaAnak} pada {$this->rentang}. Proses pengajuannya di halaman Pengajuan Izin.";
    }

    /**
     * Halaman daftar pengajuan izin.
     */
    public function url(): ?string
    {
        return route('filament.staf.resources.pengajuan-izin.index', absolute: false);
    }
}
