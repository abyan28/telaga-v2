<?php

namespace App\Notifications\Ppdb;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar bahwa pendaftaran tidak dapat diterima otomatis karena NIK anaknya sudah dipakai murid Calon atau Aktif
 * (alur 5 Saat diterima, alur 12). Untuk pemegang izin pemeriksaan PPDB, tanpa email.
 */
class NikSudahDipakai extends NotifikasiSistem
{
    public function __construct(
        public int $idPendaftaran,
        public string $namaAnak,
        public string $namaMurid,
        public string $statusMurid,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'NIK pendaftar sudah dipakai';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return 'NIK pendaftar sudah dipakai murid lain';
    }

    /**
     * Nama anak, murid pemilik NIK, dan langkah yang perlu diambil.
     */
    public function pesan(): string
    {
        return "Pendaftaran {$this->namaAnak} belum dapat diterima karena NIK-nya sama dengan murid {$this->namaMurid} ({$this->statusMurid}). Periksa apakah NIK salah ketik atau anak yang sama didaftarkan dua kali.";
    }

    /**
     * Halaman Periksa Pendaftaran.
     */
    public function url(): ?string
    {
        return route('filament.staf.ppdb.resources.pendaftaran.periksa', ['record' => $this->idPendaftaran], absolute: false);
    }
}
