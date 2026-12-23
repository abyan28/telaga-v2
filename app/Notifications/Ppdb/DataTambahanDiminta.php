<?php

namespace App\Notifications\Ppdb;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Ajakan melengkapi data tambahan untuk EMIS, dikirim ke akun pendaftar saat pendaftaran PPDB Diterima (alur 5, Data
 * tambahan untuk EMIS; spec 4A.3). Dikirimi email.
 */
class DataTambahanDiminta extends NotifikasiSistem
{
    public function __construct(
        public string $slugMurid,
        public string $namaAnak,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi untuk daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Permintaan data tambahan EMIS';
    }

    /**
     * Judul di lonceng dan subjek email.
     */
    public function judul(): string
    {
        return "Lengkapi data tambahan {$this->namaAnak}";
    }

    /**
     * Penjelasan singkat. Data ini bukan syarat menjadi murid Aktif.
     */
    public function pesan(): string
    {
        return "Sekolah meminta data tambahan untuk {$this->namaAnak}, misalnya tempat tinggal, transportasi ke sekolah, dan titik rumah di peta. Data ini dipakai untuk pelaporan ke EMIS dan bukan syarat menjadi murid aktif.";
    }

    /**
     * Halaman Data Tambahan di portal.
     */
    public function url(): ?string
    {
        return route('portal.data-tambahan', ['murid' => $this->slugMurid], absolute: false);
    }

    /**
     * Kejadian ini juga dikirimi email (alur 12).
     */
    public function punyaEmail(): bool
    {
        return true;
    }
}
