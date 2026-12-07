<?php

namespace App\Notifications\Pengumuman;

use App\Notifications\Sistem\NotifikasiSistem;
use Illuminate\Support\Str;

/**
 * Email pengumuman sekolah (alur 8 dan 12). Hanya email: pengumuman tidak dibuatkan notifikasi di sistem karena sudah
 * tampil di beranda wali dengan tanda belum dibaca. Dikirim lewat antrean massal, dan kegagalannya tidak membatalkan
 * pengumuman.
 */
class PengumumanBaru extends NotifikasiSistem
{
    public function __construct(
        public int $idPengumuman,
        public string $judulPengumuman,
        public string $isiPengumuman,
        public string $pengirim,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi untuk daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Pengumuman sekolah';
    }

    /**
     * Subjek email.
     */
    public function judul(): string
    {
        return "Pengumuman: {$this->judulPengumuman}";
    }

    /**
     * Cuplikan isi, dengan ajakan membuka portal untuk membaca lengkap dan melihat lampiran.
     */
    public function pesan(): string
    {
        return Str::limit($this->isiPengumuman, 300).' Dikirim oleh '.$this->pengirim.'. Buka portal untuk membaca selengkapnya.';
    }

    /**
     * Halaman pengumuman di portal wali.
     */
    public function url(): ?string
    {
        return route('portal.pengumuman.detail', ['pengumuman' => $this->idPengumuman], absolute: false);
    }

    /**
     * Hanya email.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Kejadian ini selalu beremail.
     */
    public function punyaEmail(): bool
    {
        return true;
    }
}
