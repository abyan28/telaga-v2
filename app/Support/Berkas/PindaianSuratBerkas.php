<?php

namespace App\Support\Berkas;

use App\Models\Sistem\Akun;
use App\Models\Surat\Surat;
use Illuminate\Support\Facades\Storage;

/**
 * Akses pindaian surat (kunci pindaian-surat, id surat): pemegang izin melihat atau mengelola surat.
 */
class PindaianSuratBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'pindaian-surat';
    }

    /**
     * Mencari pindaian. Kosong jika surat atau berkasnya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $surat = ctype_digit($id) ? Surat::query()->find((int) $id) : null;

        if ($surat === null || blank($surat->pindaian) || ! Storage::disk('local')->exists($surat->pindaian)) {
            return null;
        }

        $pdf = str_ends_with(strtolower($surat->pindaian), '.pdf');

        return new BerkasDitemukan('local', $surat->pindaian, 'pindaian-surat-'.$surat->id.($pdf ? '.pdf' : '.jpg'), $pdf ? 'application/pdf' : 'image/jpeg');
    }

    /**
     * Hanya yang boleh membuka surat.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        return $akun->can('surat.lihat') || $akun->can('surat.kelola');
    }
}
