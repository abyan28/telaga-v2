<?php

namespace App\Support\Berkas;

use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Storage;

/**
 * Akses dokumen pendaftaran PPDB (kunci dokumen-pendaftaran, id dokumen_pendaftaran): terbuka bagi akun pendaftar dan
 * pemegang izin lihat PPDB (alur 1 dan 5).
 */
class DokumenPendaftaranBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'dokumen-pendaftaran';
    }

    /**
     * Mencari dokumen. Kosong jika barisnya atau berkasnya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $dokumen = ctype_digit($id) ? DokumenPendaftaran::query()->find((int) $id) : null;

        if ($dokumen === null || ! Storage::disk('local')->exists($dokumen->berkas)) {
            return null;
        }

        $pdf = str_ends_with(strtolower($dokumen->berkas), '.pdf');

        return new BerkasDitemukan('local', $dokumen->berkas, 'dokumen-'.$dokumen->id.($pdf ? '.pdf' : '.jpg'), $pdf ? 'application/pdf' : 'image/jpeg');
    }

    /**
     * Pendaftar pemilik dokumen atau pemegang izin lihat atau periksa PPDB.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        if (! ctype_digit($id)) {
            return false;
        }

        if ($akun->can('ppdb.lihat') || $akun->can('ppdb.terima')) {
            return true;
        }

        return DokumenPendaftaran::query()
            ->whereKey((int) $id)
            ->whereHas('pendaftaran', fn ($kueri) => $kueri->where('akun_id', $akun->id))
            ->exists();
    }
}
