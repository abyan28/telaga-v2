<?php

namespace App\Policies\Keuangan;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\StatusKeringanan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Sistem\Akun;

/**
 * Keringanan per murid (spec 11.14): pemegang `keringanan.ajukan` mengajukan keringanan dan pencabutannya, pemegang
 * `keringanan.setujui` (Kepala RA) memutuskan. Pengajuan oleh pemegang `keringanan.setujui` langsung berlaku.
 */
class KeringananMuridPolicy
{
    /**
     * Membuka daftar keringanan.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('keringanan.ajukan') || $akun->can('keringanan.setujui');
    }

    /**
     * Melihat satu keringanan.
     */
    public function view(Akun $akun, KeringananMurid $keringanan): bool
    {
        return $this->viewAny($akun);
    }

    /**
     * Mengajukan keringanan untuk murid Calon atau Aktif.
     */
    public static function ajukanUntuk(Akun $akun, Murid $murid): bool
    {
        return ($akun->can('keringanan.ajukan') || $akun->can('keringanan.setujui'))
            && in_array($murid->status, [StatusMurid::Calon, StatusMurid::Aktif], true);
    }

    /**
     * Menyetujui atau menolak pengajuan yang menunggu.
     */
    public function putuskan(Akun $akun, KeringananMurid $keringanan): bool
    {
        return $akun->can('keringanan.setujui') && $keringanan->status === StatusKeringanan::Diajukan;
    }

    /**
     * Menarik pengajuan yang menunggu: pengajunya sendiri, atau pemegang izin persetujuan.
     */
    public function tarik(Akun $akun, KeringananMurid $keringanan): bool
    {
        if ($keringanan->status !== StatusKeringanan::Diajukan) {
            return false;
        }

        return $akun->can('keringanan.setujui') || ($akun->can('keringanan.ajukan') && $keringanan->diajukan_oleh_id === $akun->id);
    }

    /**
     * Mengajukan pencabutan keringanan yang Berlaku dan belum punya pencabutan yang menunggu.
     */
    public function ajukanCabut(Akun $akun, KeringananMurid $keringanan): bool
    {
        return ($akun->can('keringanan.ajukan') || $akun->can('keringanan.setujui'))
            && $keringanan->status === StatusKeringanan::Berlaku
            && ! $keringanan->pencabutanMenunggu();
    }

    /**
     * Menyetujui atau menolak pencabutan yang menunggu.
     */
    public function putuskanCabut(Akun $akun, KeringananMurid $keringanan): bool
    {
        return $akun->can('keringanan.setujui') && $keringanan->pencabutanMenunggu();
    }

    /**
     * Keringanan tidak pernah diubah langsung: perubahan persen lewat pengajuan baru.
     */
    public function update(Akun $akun, KeringananMurid $keringanan): bool
    {
        return false;
    }

    /**
     * Keringanan tidak pernah dihapus.
     */
    public function delete(Akun $akun, KeringananMurid $keringanan): bool
    {
        return false;
    }
}
