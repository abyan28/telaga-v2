<?php

namespace App\Notifications\Keuangan;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar bukti transfer baru yang Menunggu verifikasi, untuk pemegang izin verifikasi pembayaran (alur 12).
 * Tanpa email.
 */
class BuktiTransferBaru extends NotifikasiSistem
{
    public function __construct(
        public int $idPembayaran,
        public string $namaMurid,
        public string $jumlah,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Bukti transfer baru';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return 'Bukti transfer menunggu verifikasi';
    }

    /**
     * Murid dan jumlah bukti.
     */
    public function pesan(): string
    {
        return "Bukti transfer {$this->jumlah} untuk {$this->namaMurid} menunggu verifikasi.";
    }

    /**
     * Halaman verifikasi pembayaran itu.
     */
    public function url(): ?string
    {
        return route('filament.staf.pembayaran.resources.daftar-pembayaran.verifikasi', ['record' => $this->idPembayaran], absolute: false);
    }
}
