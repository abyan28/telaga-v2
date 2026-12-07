<?php

namespace App\Support\Berkas;

use App\Enums\Pengumuman\StatusPengumuman;
use App\Models\Pengumuman\LampiranPengumuman;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Akses lampiran pengumuman (kunci lampiran-pengumuman, id lampiran): terbuka bagi pembuat, pemegang izin kirim atau
 * tarik pengumuman, dan wali penerima selama pengumumannya Terbit (alur 8).
 */
class LampiranPengumumanBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'lampiran-pengumuman';
    }

    /**
     * Mencari lampiran. Kosong jika baris atau berkasnya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $lampiran = ctype_digit($id) ? LampiranPengumuman::query()->find((int) $id) : null;

        if ($lampiran === null || ! Storage::disk('local')->exists($lampiran->berkas)) {
            return null;
        }

        return new BerkasDitemukan('local', $lampiran->berkas, $lampiran->nama_berkas_asli, $lampiran->jenis_berkas);
    }

    /**
     * Pembuat, pemegang izin kirim atau tarik (draf hanya untuk pembuat), atau penerima pengumuman yang Terbit.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        $lampiran = ctype_digit($id) ? LampiranPengumuman::query()->with('pengumuman')->find((int) $id) : null;
        $pengumuman = $lampiran?->pengumuman;

        if ($pengumuman === null) {
            return false;
        }

        if ($pengumuman->dibuat_oleh_id === $akun->id) {
            return true;
        }

        if ($pengumuman->status === StatusPengumuman::Draf) {
            return false;
        }

        if ($akun->can('pengumuman.kirim') || $akun->can('pengumuman.tarik')) {
            return true;
        }

        return $pengumuman->status === StatusPengumuman::Terbit
            && DB::table('penerima_pengumuman')->where('pengumuman_id', $pengumuman->id)->where('akun_id', $akun->id)->exists();
    }
}
