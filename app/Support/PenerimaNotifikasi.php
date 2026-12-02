<?php

namespace App\Support;

use App\Enums\Sistem\Izin;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Database\Eloquent\Collection;

/**
 * Mencari akun penerima notifikasi staf (alur 12). Hanya akun aktif yang dihitung.
 */
class PenerimaNotifikasi
{
    /**
     * Semua Admin aktif. Dipakai kejadian yang memang ditujukan ke Admin, misalnya email yang tetap gagal.
     *
     * @return Collection<int, Akun>
     */
    public function admin(): Collection
    {
        return Akun::query()
            ->where('status', Akun::STATUS_AKTIF)
            ->whereHas('peran', fn ($peran) => $peran->where('kode', PeranBawaan::Admin->value))
            ->get();
    }

    /**
     * Akun aktif yang memegang izin lewat peran selain Admin. Akun yang memegang izin itu hanya karena
     * peran Admin tidak ikut menerima, agar Admin tidak menerima semua notifikasi (alur 12).
     *
     * @return Collection<int, Akun>
     */
    public function pemegangIzin(Izin $izin): Collection
    {
        $idPeran = Peran::query()
            ->with('barisIzin')
            ->get()
            ->filter(fn (Peran $peran) => ! $peran->adalahAdmin() && in_array($izin, $peran->daftarIzin(), true))
            ->modelKeys();

        return Akun::query()
            ->where('status', Akun::STATUS_AKTIF)
            ->whereHas('peran', fn ($peran) => $peran->whereIn('peran.id', $idPeran))
            ->get();
    }
}
