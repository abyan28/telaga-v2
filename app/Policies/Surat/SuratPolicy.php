<?php

namespace App\Policies\Surat;

use App\Enums\Surat\StatusSurat;
use App\Models\Sistem\Akun;
use App\Models\Surat\Surat;

/**
 * Surat keluar: dibaca pemegang `surat.lihat` atau `surat.kelola`, diubah hanya oleh `surat.kelola` menurut statusnya.
 */
class SuratPolicy
{
    /**
     * Membuka arsip surat.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('surat.lihat') || $akun->can('surat.kelola');
    }

    /**
     * Membuka dan mengunduh satu surat.
     */
    public function view(Akun $akun, Surat $surat): bool
    {
        return $this->viewAny($akun);
    }

    /**
     * Membuat Draf.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('surat.kelola');
    }

    /**
     * Mengganti berkas Word Draf.
     */
    public function update(Akun $akun, Surat $surat): bool
    {
        return $akun->can('surat.kelola') && $surat->status === StatusSurat::Draf;
    }

    /**
     * Menghapus Draf.
     */
    public function delete(Akun $akun, Surat $surat): bool
    {
        return $this->update($akun, $surat);
    }

    /**
     * Menerbitkan Draf.
     */
    public function terbitkan(Akun $akun, Surat $surat): bool
    {
        return $this->update($akun, $surat);
    }

    /**
     * Membatalkan surat yang Terbit.
     */
    public function batalkan(Akun $akun, Surat $surat): bool
    {
        return $akun->can('surat.kelola') && $surat->status === StatusSurat::Terbit;
    }

    /**
     * Mengunggah pindaian surat yang Terbit.
     */
    public function unggahPindaian(Akun $akun, Surat $surat): bool
    {
        return $this->batalkan($akun, $surat);
    }
}
