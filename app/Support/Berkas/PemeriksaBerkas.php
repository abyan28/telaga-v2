<?php

namespace App\Support\Berkas;

use App\Models\Sistem\Akun;

/**
 * Pemeriksa akses satu jenis berkas privat. Didaftarkan di config/berkas.php, dan dipakai BerkasController.
 */
interface PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat /berkas/{jenis}/{id}.
     */
    public function jenis(): string;

    /**
     * Mencari berkas dari id. Kosong jika datanya atau berkasnya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan;

    /**
     * Apakah akun boleh membuka berkas ini, sesuai izin dan batas data.
     */
    public function bolehDibuka(Akun $akun, string $id): bool;
}
