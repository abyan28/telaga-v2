<?php

namespace App\Notifications\Pengumuman;

use App\Notifications\Sistem\NotifikasiSistem;
use Illuminate\Support\Str;

/**
 * Kabar pengumuman sekolah untuk wali penerima (alur 8 dan 12, Task 14.27): selalu muncul di lonceng, dan juga lewat
 * email bila pembuatnya memilihnya. Semua saluran lewat antrean massal (sekitar 150 penerima sekali terbit), dan
 * kegagalannya tidak membatalkan pengumuman. Membuka pengumuman atau notifikasinya menandai keduanya terbaca.
 */
class PengumumanBaru extends NotifikasiSistem
{
    public function __construct(
        public int $idPengumuman,
        public string $slugPengumuman,
        public string $judulPengumuman,
        public string $isiPengumuman,
        public string $pengirim,
        public bool $denganEmail = false,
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
        return "Pengumuman baru: {$this->judulPengumuman}";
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
        return route('portal.pengumuman', ['baca' => $this->slugPengumuman], absolute: false);
    }

    /**
     * Email hanya bila pembuat memilihnya (alur 8).
     */
    public function punyaEmail(): bool
    {
        return $this->denganEmail;
    }

    /**
     * Semua saluran, termasuk lonceng, lewat antrean massal.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return [];
    }

    /**
     * Isi notifikasi di sistem, ditambah id pengumuman agar dapat ditandai terbaca saat pengumumannya dibuka.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [...parent::toDatabase($notifiable), 'pengumuman_id' => $this->idPengumuman];
    }
}
