<?php

namespace App\Support\Berkas;

use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Storage;

/**
 * Akses foto murid (kunci foto-murid): terbuka bagi akun yang boleh melihat murid itu (Murid::dapatDilihatOleh).
 */
class FotoMuridBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'foto-murid';
    }

    /**
     * Mencari foto murid. Kosong jika murid atau fotonya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $murid = ctype_digit($id) ? Murid::query()->find((int) $id) : null;

        if ($murid === null || blank($murid->foto) || ! Storage::disk('local')->exists($murid->foto)) {
            return null;
        }

        return new BerkasDitemukan('local', $murid->foto, 'foto-'.$murid->id.'.jpg', 'image/jpeg');
    }

    /**
     * Murid harus termasuk yang boleh dilihat akun.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        return ctype_digit($id) && Murid::query()->dapatDilihatOleh($akun)->whereKey((int) $id)->exists();
    }
}
