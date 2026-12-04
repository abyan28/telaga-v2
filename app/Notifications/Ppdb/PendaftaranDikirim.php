<?php

namespace App\Notifications\Ppdb;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar formulir PPDB yang dikirim atau dikirim ulang setelah perbaikan, untuk pemegang izin pemeriksaan PPDB (alur 12).
 * Tanpa email.
 */
class PendaftaranDikirim extends NotifikasiSistem
{
    public function __construct(
        public int $idPendaftaran,
        public string $namaAnak,
        public string $nomor,
        public bool $kirimUlang,
        public bool $daftarTunggu,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Pendaftaran PPDB dikirim';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return $this->kirimUlang ? 'Formulir PPDB dikirim ulang' : 'Formulir PPDB baru';
    }

    /**
     * Nama anak, nomor, dan keadaannya.
     */
    public function pesan(): string
    {
        $keadaan = match (true) {
            $this->kirimUlang => 'sudah diperbaiki dan siap diperiksa lagi',
            $this->daftarTunggu => 'masuk daftar tunggu karena kuota penuh',
            default => 'menunggu pembayaran biaya pendaftaran',
        };

        return "Formulir {$this->namaAnak} ({$this->nomor}) {$keadaan}.";
    }

    /**
     * Halaman Periksa Pendaftaran.
     */
    public function url(): ?string
    {
        return route('filament.staf.ppdb.resources.pendaftaran.periksa', ['record' => $this->idPendaftaran], absolute: false);
    }
}
