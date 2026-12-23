<?php

namespace App\Notifications\Ppdb;

use App\Enums\Ppdb\JenisPendaftaran;
use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar untuk akun Aktif bahwa sekolah membuatkan pendaftaran anaknya: atas nama orang tua, pindahan, atau peralihan
 * (alur 5, Pendaftaran; spec 4.4 Keputusan 1). Dikirimi email. Akun baru tidak menerima ini, karena sudah mendapat
 * tautan aktivasi.
 */
class PendaftaranDibuatSekolah extends NotifikasiSistem
{
    public function __construct(
        public string $slugPendaftaran,
        public string $namaAnak,
        public string $periode,
        public string $jenis,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi untuk daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Pendaftaran PPDB dibuat sekolah';
    }

    /**
     * Judul di lonceng dan subjek email.
     */
    public function judul(): string
    {
        return "Sekolah membuatkan pendaftaran {$this->namaAnak}";
    }

    /**
     * Penjelasan dan langkah berikutnya.
     */
    public function pesan(): string
    {
        // Nama periode sudah diawali "PPDB", jadi jenis PPDB tidak disebut lagi.
        $jenis = $this->jenis === JenisPendaftaran::Ppdb->label() ? '' : " {$this->jenis}";

        return "Sekolah membuatkan pendaftaran{$jenis} untuk {$this->namaAnak} di {$this->periode} dengan akun Anda. "
            .'Silakan masuk untuk melengkapi formulir dan dokumennya, lalu kirim formulirnya.';
    }

    /**
     * Rincian pendaftaran itu di menu Pendaftaran portal (spec 4.6), yang memuat tombol Lanjutkan Mengisi.
     */
    public function url(): ?string
    {
        return route('portal.pendaftaran.rincian', ['pendaftaran' => $this->slugPendaftaran], absolute: false);
    }

    /**
     * Kejadian ini juga dikirimi email (spec 4.4 Keputusan 1).
     */
    public function punyaEmail(): bool
    {
        return true;
    }
}
