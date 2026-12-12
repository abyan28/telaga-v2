<?php

namespace App\Support\Berkas;

use App\Models\Kesiswaan\DokumenMurid;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Storage;

/**
 * Akses dokumen murid (kunci dokumen-murid, id dokumen_murid): pemegang izin lihat dokumen murid, dan wali anak itu.
 */
class DokumenMuridBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'dokumen-murid';
    }

    /**
     * Mencari dokumen. Kosong jika barisnya atau berkasnya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $dokumen = ctype_digit($id) ? DokumenMurid::query()->find((int) $id) : null;

        if ($dokumen === null || ! Storage::disk('local')->exists($dokumen->berkas)) {
            return null;
        }

        $pdf = str_ends_with(strtolower($dokumen->berkas), '.pdf');

        return new BerkasDitemukan('local', $dokumen->berkas, 'dokumen-murid-'.$dokumen->id.($pdf ? '.pdf' : '.jpg'), $pdf ? 'application/pdf' : 'image/jpeg');
    }

    /**
     * Pemegang izin lihat dokumen murid, atau wali anak pemilik dokumen.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        $dokumen = ctype_digit($id) ? DokumenMurid::query()->with('murid')->find((int) $id) : null;

        if ($dokumen === null) {
            return false;
        }

        return $akun->can('lihatDokumen', $dokumen->murid) || $akun->anak()->whereKey($dokumen->murid_id)->exists();
    }
}
