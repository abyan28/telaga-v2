<?php

namespace App\Notifications\Keuangan;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar pengajuan keringanan per murid atau pencabutannya, untuk pemegang izin persetujuan (spec 11.14, alur 12).
 * Tanpa email. Alasan tidak disebut, cukup dibaca di halaman Keringanan.
 */
class KeringananMenunggu extends NotifikasiSistem
{
    public function __construct(
        public string $namaMurid,
        public string $keringanan,
        public string $pengaju,
        public bool $pencabutan = false,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Keringanan menunggu persetujuan';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return ($this->pencabutan ? 'Pencabutan keringanan ' : 'Pengajuan keringanan ')."{$this->namaMurid}";
    }

    /**
     * Murid, keringanan, dan pengajunya.
     */
    public function pesan(): string
    {
        return $this->pencabutan
            ? "{$this->pengaju} mengajukan pencabutan keringanan {$this->keringanan} untuk {$this->namaMurid}. Putuskan di halaman Keringanan."
            : "{$this->pengaju} mengajukan keringanan {$this->keringanan} untuk {$this->namaMurid}. Putuskan di halaman Keringanan.";
    }

    /**
     * Tab Menunggu Persetujuan di halaman Keringanan.
     */
    public function url(): ?string
    {
        return route('filament.staf.tagihan.resources.keringanan.index', ['tab' => 'menunggu'], absolute: false);
    }
}
