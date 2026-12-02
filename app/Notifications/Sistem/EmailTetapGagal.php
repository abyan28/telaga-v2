<?php

namespace App\Notifications\Sistem;

use App\Filament\Resources\Sistem\EmailGagal\EmailGagalResource;

/**
 * Kabar untuk Admin: ada email yang tetap gagal setelah dicoba ulang (alur 12, arsi 3).
 * Hanya notifikasi di sistem, tanpa email, karena emailnya sendiri yang bermasalah.
 */
class EmailTetapGagal extends NotifikasiSistem
{
    public function __construct(public string $jenisEmail, public string $penerimaEmail)
    {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Email tetap gagal';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return 'Email gagal terkirim';
    }

    /**
     * Jenis dan penerima email yang gagal.
     */
    public function pesan(): string
    {
        return "Email {$this->jenisEmail} ke {$this->penerimaEmail} tetap gagal setelah dicoba ulang tiga kali.";
    }

    /**
     * Halaman Email gagal, tempat Admin mengirim ulang.
     */
    public function url(): ?string
    {
        return EmailGagalResource::getUrl('index', isAbsolute: false);
    }
}
