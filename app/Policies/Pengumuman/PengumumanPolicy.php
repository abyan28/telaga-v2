<?php

namespace App\Policies\Pengumuman;

use App\Enums\Pengumuman\StatusPengumuman;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;

/**
 * Pengumuman (alur 1 dan 8): pemegang izin kirim, kirim kelas, atau tarik membuka daftarnya. Draf hanya terlihat pembuat.
 * Yang sudah terbit terlihat pemegang izin kirim dan tarik; wali kelas hanya melihat miliknya. Mengubah, menerbitkan, dan
 * menghapus hanya oleh pembuat; menarik oleh pembuat atau pemegang izin tarik.
 */
class PengumumanPolicy
{
    /**
     * Membuka daftar pengumuman.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('pengumuman.kirim') || $akun->can('pengumuman.kirim_kelas') || $akun->can('pengumuman.tarik');
    }

    /**
     * Membuat pengumuman baru.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('pengumuman.kirim') || $akun->can('pengumuman.kirim_kelas');
    }

    /**
     * Melihat satu pengumuman.
     */
    public function view(Akun $akun, Pengumuman $pengumuman): bool
    {
        if ($pengumuman->dibuat_oleh_id === $akun->id) {
            return true;
        }

        return $pengumuman->status !== StatusPengumuman::Draf && ($akun->can('pengumuman.kirim') || $akun->can('pengumuman.tarik'));
    }

    /**
     * Mengubah pengumuman Draf atau Terbit milik sendiri.
     */
    public function update(Akun $akun, Pengumuman $pengumuman): bool
    {
        return $pengumuman->dibuat_oleh_id === $akun->id && $this->create($akun) && $pengumuman->status !== StatusPengumuman::Ditarik;
    }

    /**
     * Menerbitkan draf milik sendiri.
     */
    public function terbitkan(Akun $akun, Pengumuman $pengumuman): bool
    {
        return $pengumuman->dibuat_oleh_id === $akun->id && $this->create($akun) && $pengumuman->status === StatusPengumuman::Draf;
    }

    /**
     * Menarik pengumuman yang Terbit: milik sendiri, atau milik orang lain bagi pemegang izin tarik.
     */
    public function tarik(Akun $akun, Pengumuman $pengumuman): bool
    {
        return $pengumuman->status === StatusPengumuman::Terbit
            && ($pengumuman->dibuat_oleh_id === $akun->id || $akun->can('pengumuman.tarik'));
    }

    /**
     * Menghapus draf milik sendiri.
     */
    public function delete(Akun $akun, Pengumuman $pengumuman): bool
    {
        return $pengumuman->dibuat_oleh_id === $akun->id && $pengumuman->status === StatusPengumuman::Draf;
    }

    /**
     * Melihat siapa yang sudah dan belum membaca, untuk pengumuman yang pernah terbit.
     */
    public function pembaca(Akun $akun, Pengumuman $pengumuman): bool
    {
        return $pengumuman->status !== StatusPengumuman::Draf && $this->view($akun, $pengumuman);
    }
}
