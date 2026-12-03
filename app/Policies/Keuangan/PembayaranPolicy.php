<?php

namespace App\Policies\Keuangan;

use App\Enums\Keuangan\StatusPembayaran;
use App\Models\Keuangan\Pembayaran;
use App\Models\Sistem\Akun;

/**
 * Pembayaran (alur 1 dan 6): melihat dengan izin pembayaran mana pun, mencatat dengan `pembayaran.catat`, memverifikasi
 * dengan `pembayaran.verifikasi`, dan membatalkan dengan `pembayaran.batal`. Wali mengunggah bukti lewat portal.
 */
class PembayaranPolicy
{
    /**
     * Membuka halaman pembayaran.
     */
    public static function bolehMelihat(Akun $akun): bool
    {
        return $akun->can('pembayaran.lihat')
            || $akun->can('pembayaran.catat')
            || $akun->can('pembayaran.verifikasi')
            || $akun->can('pembayaran.batal')
            || $akun->can('pembayaran.pengembalian');
    }

    /**
     * Membuka daftar pembayaran.
     */
    public function viewAny(Akun $akun): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Melihat rincian satu pembayaran.
     */
    public function view(Akun $akun, Pembayaran $pembayaran): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Mencatat pembayaran langsung.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('pembayaran.catat');
    }

    /**
     * Mengesahkan atau menolak bukti yang Menunggu verifikasi.
     */
    public function verifikasi(Akun $akun, Pembayaran $pembayaran): bool
    {
        return $akun->can('pembayaran.verifikasi') && $pembayaran->status === StatusPembayaran::MenungguVerifikasi;
    }

    /**
     * Membatalkan pembayaran Sah.
     */
    public function batalkan(Akun $akun, Pembayaran $pembayaran): bool
    {
        return $akun->can('pembayaran.batal') && $pembayaran->status === StatusPembayaran::Sah;
    }

    /**
     * Pembayaran tidak pernah diubah langsung (alur 6).
     */
    public function update(Akun $akun, Pembayaran $pembayaran): bool
    {
        return false;
    }

    /**
     * Pembayaran tidak pernah dihapus, hanya dibatalkan.
     */
    public function delete(Akun $akun, Pembayaran $pembayaran): bool
    {
        return false;
    }
}
