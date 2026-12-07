<?php

namespace App\Notifications\Rapor;

use App\Enums\Rapor\JenisRapor;
use App\Filament\Pages\Rapor\IsiRapor;
use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar untuk wali kelas bahwa Kepala RA mengembalikan rapor dengan catatan (alur 9 dan 12). Tanpa email.
 */
class RaporDikembalikan extends NotifikasiSistem
{
    public function __construct(
        public int $idRapor,
        public string $namaAnak,
        public string $catatan,
        public JenisRapor $jenisRapor = JenisRapor::Utama,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Rapor dikembalikan';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return "{$this->jenisRapor->label()} {$this->namaAnak} dikembalikan";
    }

    /**
     * Catatan Kepala RA.
     */
    public function pesan(): string
    {
        return 'Catatan Kepala RA: '.self::kalimat($this->catatan).' Perbaiki rapornya, lalu ajukan ulang.';
    }

    /**
     * Halaman isi rapor itu.
     */
    public function url(): ?string
    {
        return IsiRapor::getUrl(['rapor' => $this->idRapor], isAbsolute: false);
    }
}
