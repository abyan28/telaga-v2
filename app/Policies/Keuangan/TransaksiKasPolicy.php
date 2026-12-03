<?php

namespace App\Policies\Keuangan;

use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;

/**
 * Catatan kas (alur 1 dan 7): melihat dengan izin kas mana pun, mencatat dengan `kas.catat`, membatalkan catatan
 * manual dengan `kas.batal`. Baris buku besar tidak pernah diubah atau dihapus.
 */
class TransaksiKasPolicy
{
    /**
     * Membuka halaman kas.
     */
    public static function bolehMelihat(Akun $akun): bool
    {
        return $akun->can('kas.lihat') || $akun->can('kas.atur') || $akun->can('kas.catat') || $akun->can('kas.batal');
    }

    /**
     * Membuka daftar catatan kas.
     */
    public function viewAny(Akun $akun): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Melihat satu catatan.
     */
    public function view(Akun $akun, TransaksiKas $baris): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Mencatat uang masuk, uang keluar, atau pindah dana.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('kas.catat');
    }

    /**
     * Membatalkan catatan manual yang masih berlaku.
     */
    public function batalkan(Akun $akun, TransaksiKas $baris): bool
    {
        return $akun->can('kas.batal') && ! $baris->otomatis() && ! $baris->adalahPembalik() && ! $baris->pembalik()->exists();
    }

    /**
     * Baris buku besar tidak dapat diubah.
     */
    public function update(Akun $akun, TransaksiKas $baris): bool
    {
        return false;
    }

    /**
     * Baris buku besar tidak dapat dihapus.
     */
    public function delete(Akun $akun, TransaksiKas $baris): bool
    {
        return false;
    }
}
