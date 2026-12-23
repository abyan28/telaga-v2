<?php

namespace App\Notifications\Rapor;

use App\Enums\Rapor\JenisRapor;
use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar untuk wali bahwa rapor anaknya sudah dapat dilihat, pada tanggal pembagian atau saat terbit sesudahnya
 * (alur 9 dan 12). Dikirimi email.
 */
class RaporTerbit extends NotifikasiSistem
{
    public function __construct(
        public string $slugMurid,
        public string $namaAnak,
        public string $semester,
        public int $versi,
        public JenisRapor $jenisRapor = JenisRapor::Utama,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi untuk daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Rapor terbit';
    }

    /**
     * Judul di lonceng dan subjek email.
     */
    public function judul(): string
    {
        $rapor = $this->jenisRapor->label();

        return $this->versi > 1 ? "{$rapor} {$this->namaAnak} diperbarui" : "{$rapor} {$this->namaAnak} sudah dapat dilihat";
    }

    /**
     * Semester rapor dan ke mana membukanya.
     */
    public function pesan(): string
    {
        $awal = $this->versi > 1 ? 'Versi terbaru '.$this->jenisRapor->sebutan() : $this->jenisRapor->label();

        return "{$awal} semester {$this->semester} untuk {$this->namaAnak} sudah dapat dilihat dan diunduh di menu Rapor.";
    }

    /**
     * Halaman Rapor portal wali untuk anak itu.
     */
    public function url(): ?string
    {
        return route('portal.rapor', ['anak' => $this->slugMurid], absolute: false);
    }

    /**
     * Kejadian ini juga dikirimi email (alur 12).
     */
    public function punyaEmail(): bool
    {
        return true;
    }
}
