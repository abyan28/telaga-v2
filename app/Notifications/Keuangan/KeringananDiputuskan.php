<?php

namespace App\Notifications\Keuangan;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Keputusan Kepala RA atas pengajuan keringanan atau pencabutannya, untuk pengajunya (spec 11.14, alur 12). Tanpa email.
 */
class KeringananDiputuskan extends NotifikasiSistem
{
    public function __construct(
        public string $namaMurid,
        public string $keringanan,
        public bool $disetujui,
        public bool $pencabutan = false,
        public ?string $catatan = null,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Keputusan keringanan';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        $apa = $this->pencabutan ? 'Pencabutan keringanan' : 'Keringanan';

        return "{$apa} {$this->namaMurid} ".($this->disetujui ? 'disetujui' : 'ditolak');
    }

    /**
     * Keringanan dan hasilnya, beserta catatan jika ada.
     */
    public function pesan(): string
    {
        $apa = $this->pencabutan ? "Pencabutan keringanan {$this->keringanan}" : "Keringanan {$this->keringanan}";
        $hasil = "{$apa} untuk {$this->namaMurid} ".($this->disetujui ? 'disetujui.' : 'ditolak.');

        return filled($this->catatan) ? "{$hasil} Catatan: ".self::kalimat($this->catatan) : $hasil;
    }

    /**
     * Halaman Keringanan.
     */
    public function url(): ?string
    {
        return route('filament.staf.tagihan.resources.keringanan.index', absolute: false);
    }
}
