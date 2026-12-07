<?php

namespace App\Support\Berkas;

use App\Models\Rapor\FotoKegiatan;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use Illuminate\Support\Facades\Storage;

/**
 * Akses foto galeri kegiatan (kunci foto-kegiatan, id foto): terbuka bagi pemegang `rapor.lihat` dan guru yang pernah atau
 * sedang mengampu kelas foto itu (alur 9, Foto lampiran). Wali tidak membukanya langsung; fotonya ikut di PDF rapor.
 */
class FotoKegiatanBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'foto-kegiatan';
    }

    /**
     * Mencari foto. Kosong jika baris atau berkasnya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $foto = ctype_digit($id) ? FotoKegiatan::query()->find((int) $id) : null;

        if ($foto === null || ! Storage::disk('local')->exists($foto->berkas)) {
            return null;
        }

        return new BerkasDitemukan('local', $foto->berkas, 'foto-kegiatan-'.$foto->id.'.jpg', 'image/jpeg');
    }

    /**
     * Pemegang izin lihat rapor, atau guru kelas foto itu.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        $foto = ctype_digit($id) ? FotoKegiatan::query()->with('kelas')->find((int) $id) : null;

        return $foto !== null && AturanRapor::bolehMelihat($akun, $foto->kelas);
    }
}
