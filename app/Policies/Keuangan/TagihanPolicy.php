<?php

namespace App\Policies\Keuangan;

use App\Enums\Keuangan\StatusTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;

/**
 * Tagihan (alur 1 dan 6): melihat dengan izin tagihan mana pun, membuat dan membatalkan dengan `tagihan.kelola`,
 * dan keringanan dengan `tagihan.keringanan`.
 */
class TagihanPolicy
{
    /**
     * Membuka daftar tagihan.
     */
    public static function bolehMelihat(Akun $akun): bool
    {
        return $akun->can('tagihan.lihat') || $akun->can('tagihan.kelola') || $akun->can('tagihan.keringanan');
    }

    /**
     * Membuka daftar tagihan.
     */
    public function viewAny(Akun $akun): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Melihat satu tagihan.
     */
    public function view(Akun $akun, Tagihan $tagihan): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Membuat tagihan satuan.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('tagihan.kelola');
    }

    /**
     * Membatalkan tagihan yang belum dibatalkan dan belum punya pembayaran Sah.
     */
    public function batalkan(Akun $akun, Tagihan $tagihan): bool
    {
        return $akun->can('tagihan.kelola')
            && $tagihan->status !== StatusTagihan::Dibatalkan
            && ! $tagihan->punyaPembayaranSah();
    }

    /**
     * Memberi keringanan pada tagihan yang belum lunas: Belum dibayar atau Sebagian (spec 11.14).
     */
    public function keringanan(Akun $akun, Tagihan $tagihan): bool
    {
        return $akun->can('tagihan.keringanan') && in_array($tagihan->status, StatusTagihan::belumLunas(), true);
    }

    /**
     * Tagihan tidak pernah diubah langsung atau dihapus (alur 6).
     */
    public function update(Akun $akun, Tagihan $tagihan): bool
    {
        return false;
    }

    /**
     * Tagihan tidak pernah dihapus, hanya dibatalkan.
     */
    public function delete(Akun $akun, Tagihan $tagihan): bool
    {
        return false;
    }
}
