<?php

namespace App\Policies\Sistem;

use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;

/**
 * Pegawai dikelola pemegang izin pegawai.kelola (bawaan Operator dan Admin, alur 10). Pegawai boleh tanpa akun. Satu orang
 * satu akun, jadi pegawai yang juga wali murid boleh dihubungkan ke akun walinya (Task 11.13), tetapi melengkapi profil
 * dari akun (Manajemen Akun) hanya untuk akun guru dan staf.
 */
class PegawaiPolicy
{
    /**
     * Membuka daftar dan rincian pegawai.
     */
    public function viewAny(Akun $pelaku): bool
    {
        return $pelaku->can('pegawai.kelola');
    }

    /**
     * Membuka rincian satu pegawai.
     */
    public function view(Akun $pelaku, Pegawai $pegawai): bool
    {
        return $pelaku->can('pegawai.kelola');
    }

    /**
     * Menambah pegawai baru.
     */
    public function create(Akun $pelaku): bool
    {
        return $pelaku->can('pegawai.kelola');
    }

    /**
     * Mengubah data satu pegawai.
     */
    public function update(Akun $pelaku, Pegawai $pegawai): bool
    {
        return $pelaku->can('pegawai.kelola');
    }

    /**
     * Mengganti, menghapus, dan membuka foto pegawai: pengelola pegawai, atau pegawai itu sendiri (Task 12.9).
     */
    public function gantiFoto(Akun $pelaku, Pegawai $pegawai): bool
    {
        return $pelaku->can('pegawai.kelola') || $pegawai->akun_id === $pelaku->id;
    }

    /**
     * Mengunduh Biodata (PDF) satu pegawai (Task 14.21): pemegang izin data lengkap yang boleh melihat pegawai itu, atau
     * pegawai itu sendiri dari halaman Profil.
     */
    public function unduhBiodata(Akun $pelaku, Pegawai $pegawai): bool
    {
        return ($pelaku->can('ekspor.data_lengkap') && $this->view($pelaku, $pegawai)) || $pegawai->akun_id === $pelaku->id;
    }

    /**
     * Menghubungkan pegawai ke satu akun. Akun apa pun boleh, termasuk akun hanya-Wali dan calon wali.
     */
    public function hubungkan(Akun $pelaku, Akun $akun): bool
    {
        return $pelaku->can('pegawai.kelola');
    }

    /**
     * Membuat atau melengkapi pegawai dari akun guru atau staf (Lengkapi Profil di Manajemen Akun). Akun hanya-Wali ditolak.
     */
    public function lengkapiProfil(Akun $pelaku, Akun $akun): bool
    {
        return $pelaku->can('pegawai.kelola') && $akun->punyaPeranStaf();
    }
}
