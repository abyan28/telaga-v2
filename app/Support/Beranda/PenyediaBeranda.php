<?php

namespace App\Support\Beranda;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;

/**
 * Penyedia isi beranda satu peran bawaan (ui 7). Setiap task modul menambah penyedianya sendiri
 * dan mendaftarkannya di App\Actions\Beranda\SusunBeranda::PENYEDIA.
 */
interface PenyediaBeranda
{
    /**
     * Peran bawaan yang mendapat bagian ini di berandanya.
     */
    public function peran(): PeranBawaan;

    /**
     * Bagian beranda untuk akun ini, atau null jika tidak ada pekerjaan yang dapat ditampilkan.
     * Butir yang halaman tujuannya tidak boleh dibuka akun itu tidak disertakan.
     */
    public function bagian(Akun $akun): ?BagianBeranda;
}
