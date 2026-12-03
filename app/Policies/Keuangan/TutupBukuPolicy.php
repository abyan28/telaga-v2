<?php

namespace App\Policies\Keuangan;

use App\Models\Keuangan\TutupBuku;
use App\Models\Sistem\Akun;

/**
 * Tutup buku (alur 1 dan 7): melihat dengan izin kas mana pun, menutup bulan dengan `kas.tutup_buku`, dan membuka
 * kembali dengan `kas.buka_bulan` (bawaannya Admin). Urutan bulan diperiksa action.
 */
class TutupBukuPolicy
{
    /**
     * Membuka halaman Tutup Buku.
     */
    public function viewAny(Akun $akun): bool
    {
        return TransaksiKasPolicy::bolehMelihat($akun) || $akun->can('kas.tutup_buku') || $akun->can('kas.buka_bulan');
    }

    /**
     * Melihat satu bulan yang ditutup.
     */
    public function view(Akun $akun, TutupBuku $tutupBuku): bool
    {
        return $this->viewAny($akun);
    }

    /**
     * Menutup bulan.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('kas.tutup_buku');
    }

    /**
     * Penutupan tidak pernah diubah.
     */
    public function update(Akun $akun, TutupBuku $tutupBuku): bool
    {
        return false;
    }

    /**
     * Membuka kembali bulan (menghapus barisnya).
     */
    public function delete(Akun $akun, TutupBuku $tutupBuku): bool
    {
        return $akun->can('kas.buka_bulan');
    }
}
