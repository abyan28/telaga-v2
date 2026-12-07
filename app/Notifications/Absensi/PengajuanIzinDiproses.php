<?php

namespace App\Notifications\Absensi;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar untuk wali bahwa pengajuan izin atau sakit anaknya Diterima atau Ditolak (alur 8 dan 12). Tanpa email.
 */
class PengajuanIzinDiproses extends NotifikasiSistem
{
    public function __construct(
        public string $namaAnak,
        public string $jenis,
        public string $rentang,
        public bool $diterima,
        public ?string $alasanTolak = null,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Pengajuan izin atau sakit diproses';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return 'Pengajuan '.mb_strtolower($this->jenis)." {$this->namaAnak} ".($this->diterima ? 'diterima' : 'ditolak');
    }

    /**
     * Hasilnya, beserta alasan jika ditolak.
     */
    public function pesan(): string
    {
        $dasar = "Pengajuan {$this->jenis} {$this->namaAnak} untuk {$this->rentang} ".($this->diterima ? 'diterima. Absensinya sudah diisi.' : 'ditolak.');

        return $this->diterima ? $dasar : "{$dasar} Alasan: ".self::kalimat($this->alasanTolak);
    }

    /**
     * Halaman Absensi di portal wali.
     */
    public function url(): ?string
    {
        return route('portal.absensi', absolute: false);
    }
}
