<?php

namespace App\Policies\Keuangan;

use App\Enums\Keuangan\StatusSetoran;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Sistem\Akun;

/**
 * Setoran tabungan (alur 1 dan 7): wali kelas mencatat, mengubah, dan membatalkan setoran kelasnya selama Dicatat;
 * Bendahara memposting dan membatalkan. Batas data per kelas ada di `SetoranTabungan::scopeDapatDilihatOleh()`.
 */
class SetoranTabunganPolicy
{
    /**
     * Membuka halaman Setoran.
     */
    public static function bolehMelihat(Akun $akun): bool
    {
        foreach (['tabungan.lihat', 'tabungan.lihat_kelas', 'tabungan.setor_kelas', 'tabungan.posting', 'tabungan.transaksi', 'tabungan.batal'] as $izin) {
            if ($akun->can($izin)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Membuka daftar setoran.
     */
    public function viewAny(Akun $akun): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Melihat satu setoran, dalam batas data akun.
     */
    public function view(Akun $akun, SetoranTabungan $setoran): bool
    {
        return SetoranTabungan::query()->dapatDilihatOleh($akun)->whereKey($setoran->id)->exists();
    }

    /**
     * Mencatat setoran kelas.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('tabungan.setor_kelas');
    }

    /**
     * Mengubah setoran: hanya pencatatnya, selama masih Dicatat.
     */
    public function update(Akun $akun, SetoranTabungan $setoran): bool
    {
        return $akun->can('tabungan.setor_kelas') && $setoran->dicatat_oleh_id === $akun->id && $setoran->status === StatusSetoran::Dicatat;
    }

    /**
     * Memposting setoran yang masih Dicatat.
     */
    public function posting(Akun $akun, SetoranTabungan $setoran): bool
    {
        return $akun->can('tabungan.posting') && $setoran->status === StatusSetoran::Dicatat;
    }

    /**
     * Membatalkan: setoran Dicatat oleh pencatatnya atau pemegang `tabungan.batal`; setoran Diposting hanya oleh
     * pemegang `tabungan.batal`.
     */
    public function batalkan(Akun $akun, SetoranTabungan $setoran): bool
    {
        return match ($setoran->status) {
            StatusSetoran::Dicatat => $akun->can('tabungan.batal') || $this->update($akun, $setoran),
            StatusSetoran::Diposting => $akun->can('tabungan.batal'),
            StatusSetoran::Dibatalkan => false,
        };
    }

    /**
     * Setoran tidak dihapus; dibatalkan dengan alasan.
     */
    public function delete(Akun $akun, SetoranTabungan $setoran): bool
    {
        return false;
    }
}
