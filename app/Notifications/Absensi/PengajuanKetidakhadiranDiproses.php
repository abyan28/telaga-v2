<?php

namespace App\Notifications\Absensi;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Hasil pengajuan ketidakhadiran untuk pegawai yang mengajukan (alur 10 dan 12). Tanpa email.
 */
class PengajuanKetidakhadiranDiproses extends NotifikasiSistem
{
    public function __construct(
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
        return 'Hasil pengajuan ketidakhadiran';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return "Pengajuan {$this->jenis} ".($this->diterima ? 'diterima' : 'ditolak');
    }

    /**
     * Tanggal dan hasilnya, beserta alasan jika ditolak.
     */
    public function pesan(): string
    {
        return $this->diterima
            ? "Pengajuan {$this->jenis} Anda pada {$this->rentang} diterima."
            : "Pengajuan {$this->jenis} Anda pada {$this->rentang} ditolak: {$this->alasanTolak}";
    }

    /**
     * Halaman daftar pengajuan.
     */
    public function url(): ?string
    {
        return route('filament.staf.resources.pengajuan-ketidakhadiran.index', absolute: false);
    }
}
