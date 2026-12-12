<?php

namespace App\Support\Berkas;

use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Akses foto pegawai (kunci foto-pegawai): pemegang izin pegawai.kelola dan pegawai itu sendiri.
 */
class FotoPegawaiBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'foto-pegawai';
    }

    /**
     * Mencari foto pegawai. Kosong jika pegawai atau fotonya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $pegawai = $this->pegawai($id);

        if ($pegawai === null || blank($pegawai->foto) || ! Storage::disk('local')->exists($pegawai->foto)) {
            return null;
        }

        return new BerkasDitemukan('local', $pegawai->foto, 'foto-pegawai-'.$pegawai->id.'.jpg', 'image/jpeg');
    }

    /**
     * Mengikuti izin mengganti foto pegawai.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        $pegawai = $this->pegawai($id);

        return $pegawai !== null && Gate::forUser($akun)->allows('gantiFoto', $pegawai);
    }

    /**
     * Pegawai menurut id di alamat.
     */
    private function pegawai(string $id): ?Pegawai
    {
        return ctype_digit($id) ? Pegawai::query()->find((int) $id) : null;
    }
}
