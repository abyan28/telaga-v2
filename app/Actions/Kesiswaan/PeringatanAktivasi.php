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
    /** Banyaknya contoh nama yang disebut dalam satu peringatan. */
    private const CONTOH = 5;

    public function __construct(private TerapkanRencanaKenaikan $kenaikan) {}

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

        // Murid yang punya rencana kenaikan akan ditempatkan atau diluluskan saat aktivasi, jadi tidak dihitung.
        $belumDitempatkan = Murid::query()
            ->where('status', StatusMurid::Aktif)
            ->whereDoesntHave('penempatan', fn ($penempatan) => $penempatan->whereIn('kelas_id', $kelas->pluck('id')))
            ->whereDoesntHave('rencanaKenaikan', fn ($rencana) => $rencana->where('tahun_ajaran_id', $tahun->id)->whereNull('diterapkan_pada'))
            ->orderBy('nama_lengkap')
            ->pluck('nama_lengkap');

        if ($belumDitempatkan->isNotEmpty()) {
            $peringatan[] = "{$belumDitempatkan->count()} murid Aktif belum ditempatkan dan belum punya rencana kenaikan ke tahun ajaran {$tahun->nama}: {$this->contoh($belumDitempatkan->all())}.";
        }

        $dilewati = array_map(
            fn (array $baris): string => "{$baris['murid']} ({$baris['alasan']})",
            $this->kenaikan->pilah($tahun)['dilewati'],
        );

        if ($dilewati !== []) {
            $peringatan[] = count($dilewati)." rencana kenaikan akan dilewati: {$this->contoh($dilewati)}.";
        }

        return $peringatan;
    }

    /**
     * Beberapa nama pertama, ditambah "dan N lainnya" jika daftarnya lebih panjang.
     *
     * @param  array<int, string>  $nama
     */
    private function contoh(array $nama): string
    {
        $sisa = count($nama) - self::CONTOH;

        return implode(', ', array_slice($nama, 0, self::CONTOH)).($sisa > 0 ? " dan {$sisa} lainnya" : '');
    }
}
