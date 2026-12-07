<?php

namespace App\Notifications\Rapor;

use App\Filament\Pages\Rapor\PersetujuanRapor;
use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar untuk Kepala RA bahwa wali kelas mengajukan rapor (alur 9 dan 12). Satu notifikasi untuk satu pengajuan,
 * berapa pun jumlah rapornya. Tanpa email.
 */
class RaporDiajukan extends NotifikasiSistem
{
    public function __construct(
        public int $idKelas,
        public int $idSemester,
        public string $namaKelas,
        public string $semester,
        public int $jumlah,
        public string $pengaju,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Rapor diajukan';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return "{$this->jumlah} rapor kelas {$this->namaKelas} menunggu persetujuan";
    }

    /**
     * Pengaju, kelas, dan semesternya.
     */
    public function pesan(): string
    {
        return "{$this->pengaju} mengajukan {$this->jumlah} rapor kelas {$this->namaKelas} semester {$this->semester}. Periksa dan setujui di halaman Persetujuan Rapor.";
    }

    /**
     * Halaman Persetujuan Rapor untuk kelas dan semester itu.
     */
    public function url(): ?string
    {
        return PersetujuanRapor::getUrl(['kelas' => $this->idKelas, 'semester' => $this->idSemester], isAbsolute: false);
    }
}
