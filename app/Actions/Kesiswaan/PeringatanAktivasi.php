<?php

namespace App\Actions\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\TahunAjaran;

/**
 * Peringatan yang ditampilkan sebelum tahun ajaran diaktifkan (alur 4). Peringatan tidak memblokir.
 * Task murid, PPDB, dan rapor menambah pemeriksaannya di sini, misalnya murid aktif yang belum
 * ditempatkan, Calon yang akan dibatalkan, dan rapor yang belum terbit.
 */
class PeringatanAktivasi
{
    /**
     * Daftar kalimat peringatan untuk tahun ajaran yang akan diaktifkan. Kosong jika tidak ada.
     *
     * @return list<string>
     */
    public function untuk(TahunAjaran $tahun): array
    {
        $peringatan = [];
        $kelas = Kelas::query()->where('tahun_ajaran_id', $tahun->id)->orderBy('nama')->get();

        if ($kelas->isEmpty()) {
            $peringatan[] = "Tahun ajaran {$tahun->nama} belum punya kelas.";
        }

        $tanpaWali = $kelas->filter(
            fn (Kelas $k) => ! $k->penugasan()->where('jenis', JenisPenugasan::WaliKelas)->exists(),
        );

        if ($tanpaWali->isNotEmpty()) {
            $peringatan[] = 'Kelas yang belum punya wali kelas: '.$tanpaWali->pluck('nama')->implode(', ').'.';
        }

        return $peringatan;
    }
}
