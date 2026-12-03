<?php

namespace App\Actions\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;

/**
 * Peringatan yang ditampilkan sebelum tahun ajaran diaktifkan (alur 4). Peringatan tidak memblokir.
 * Task PPDB dan rapor menambah pemeriksaannya di sini, misalnya Calon yang akan dibatalkan
 * dan rapor yang belum terbit.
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

        $belumDitempatkan = Murid::query()
            ->where('status', StatusMurid::Aktif)
            ->whereDoesntHave('penempatan', fn ($penempatan) => $penempatan->whereIn('kelas_id', $kelas->pluck('id')))
            ->orderBy('nama_lengkap')
            ->pluck('nama_lengkap');

        if ($belumDitempatkan->isNotEmpty()) {
            $contoh = $belumDitempatkan->take(5)->implode(', ');
            $sisa = $belumDitempatkan->count() - 5;

            $peringatan[] = "{$belumDitempatkan->count()} murid Aktif belum ditempatkan di kelas tahun ajaran {$tahun->nama}: {$contoh}".($sisa > 0 ? " dan {$sisa} lainnya" : '').'.';
        }

        return $peringatan;
    }
}
