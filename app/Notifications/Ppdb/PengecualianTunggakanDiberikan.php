<?php

namespace App\Notifications\Ppdb;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar untuk wali yang menunggak bahwa sekolah mengizinkannya mengirim formulir PPDB periode itu (spec 11.14, alur 12).
 * Tanpa email.
 */
class PengecualianTunggakanDiberikan extends NotifikasiSistem
{
    public function __construct(public string $periode)
    {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Izin mengirim formulir PPDB';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return 'Formulir PPDB sudah dapat dikirim';
    }

    /**
     * Penjelasan singkat.
     */
    public function pesan(): string
    {
        return "Sekolah mengizinkan Anda mengirim formulir {$this->periode} walaupun masih ada tunggakan. Tunggakan tetap perlu dilunasi.";
    }

    /**
     * Menu Pendaftaran portal.
     */
    public function url(): ?string
    {
        return route('portal.pendaftaran', absolute: false);
    }
}
