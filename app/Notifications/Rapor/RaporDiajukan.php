<?php

namespace App\Notifications\Rapor;

use App\Enums\Rapor\JenisRapor;
use App\Filament\Pages\Rapor\PersetujuanRapor;
use App\Filament\Pages\Rapor\PersetujuanRaporHafalan;
use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar untuk Kepala RA bahwa wali kelas atau Guru Qiraati mengajukan rapor (alur 9 dan 12). Satu notifikasi untuk satu pengajuan,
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
        public JenisRapor $jenisRapor = JenisRapor::Utama,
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
        return "{$this->jumlah} {$this->jenisRapor->sebutan()} kelas {$this->namaKelas} menunggu persetujuan";
    }

    /**
     * Pengaju, kelas, dan semesternya.
     */
    public function pesan(): string
    {
        return "{$this->pengaju} mengajukan {$this->jumlah} {$this->jenisRapor->sebutan()} kelas {$this->namaKelas} semester {$this->semester}. Periksa dan setujui di halaman Persetujuan {$this->jenisRapor->label()}.";
    }

    /**
     * Halaman Persetujuan Rapor untuk kelas dan semester itu.
     */
    public function url(): ?string
    {
        $halaman = $this->jenisRapor === JenisRapor::Hafalan ? PersetujuanRaporHafalan::class : PersetujuanRapor::class;

        return $halaman::getUrl(['kelas' => $this->idKelas, 'semester' => $this->idSemester], isAbsolute: false);
    }
}
