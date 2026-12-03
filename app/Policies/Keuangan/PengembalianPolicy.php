<?php

namespace App\Policies\Keuangan;

use App\Enums\Keuangan\StatusPengembalian;
use App\Models\Keuangan\Pengembalian;
use App\Models\Sistem\Akun;

/**
 * Pengembalian uang (alur 1 dan 6): dilihat pemegang izin pembayaran, dicatat dengan `pembayaran.pengembalian`,
 * dan dibatalkan dengan `pembayaran.batal`.
 */
class PengembalianPolicy
{
    /**
     * Membuka daftar pengembalian.
     */
    public function viewAny(Akun $akun): bool
    {
        return PembayaranPolicy::bolehMelihat($akun);
    }

    /**
     * Melihat satu pengembalian.
     */
    public function view(Akun $akun, Pengembalian $pengembalian): bool
    {
        return PembayaranPolicy::bolehMelihat($akun);
    }

    /**
     * Mencatat pengembalian.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('pembayaran.pengembalian');
    }

    /**
     * Membatalkan pengembalian Sah.
     */
    public function batalkan(Akun $akun, Pengembalian $pengembalian): bool
    {
        return $akun->can('pembayaran.batal') && $pengembalian->status === StatusPengembalian::Sah;
    }

    /**
     * Pengembalian tidak diubah langsung.
     */
    public function update(Akun $akun, Pengembalian $pengembalian): bool
    {
        return false;
    }

    /**
     * Pengembalian tidak dihapus, hanya dibatalkan.
     */
    public function delete(Akun $akun, Pengembalian $pengembalian): bool
    {
        return false;
    }
}
