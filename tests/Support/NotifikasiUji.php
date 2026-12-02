<?php

namespace Tests\Support;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Notifikasi khusus tes, mewakili notifikasi kejadian yang dibuat task modul di tahap berikutnya.
 */
class NotifikasiUji extends NotifikasiSistem
{
    public function __construct(
        public string $judulUji = 'Tagihan baru',
        public string $pesanUji = 'Tagihan SPP Desember sudah terbit.',
        public ?string $urlUji = '/portal/tagihan',
        public bool $denganEmail = false,
    ) {
        parent::__construct();
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return $this->judulUji;
    }

    /**
     * Isi pesan.
     */
    public function pesan(): string
    {
        return $this->pesanUji;
    }

    /**
     * Halaman tujuan.
     */
    public function url(): ?string
    {
        return $this->urlUji;
    }

    /**
     * Apakah kejadian ini juga dikirimi email.
     */
    public function punyaEmail(): bool
    {
        return $this->denganEmail;
    }
}
