<?php

namespace App\Actions\Rapor;

use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Rapor\BagianHafalan;
use App\Support\Rapor\TemplateHafalanBawaan;
use Illuminate\Support\Facades\DB;

/**
 * Menyiapkan butir hafalan setiap kelompok untuk satu tahun ajaran (alur 9, Rapor hafalan). Kelompok yang sudah punya
 * butir dibiarkan. Selain itu disalin dari tahun sebelumnya (butir aktif saja), atau dari isi bawaan. Dipanggil dari
 * action yang sudah memeriksa izin, sehingga tidak memeriksa izin dan tidak mencatat log sendiri.
 */
class SiapkanTemplateHafalan
{
    /**
     * Mengisi butir hafalan tahun ajaran. Mengembalikan true jika ada yang baru dibuat.
     */
    public function handle(TahunAjaran $tahun): bool
    {
        return DB::transaction(function () use ($tahun): bool {
            $dibuat = false;

            foreach (Tingkat::query()->orderBy('urutan')->get() as $tingkat) {
                if (BagianHafalan::query()->where('tahun_ajaran_id', $tahun->id)->where('tingkat_id', $tingkat->id)->exists()) {
                    continue;
                }

                $sumber = $this->sumber($tahun, $tingkat);
                $sumber === null ? $this->isiBawaan($tahun, $tingkat) : $this->salin($sumber, $tahun, $tingkat);
                $dibuat = true;
            }

            return $dibuat;
        });
    }

    /**
     * Tahun ajaran terdekat sebelumnya yang sudah punya butir hafalan kelompok itu.
     */
    private function sumber(TahunAjaran $tahun, Tingkat $tingkat): ?TahunAjaran
    {
        return TahunAjaran::query()
            ->where('tanggal_mulai', '<', $tahun->tanggal_mulai->toDateString())
            ->whereIn('id', BagianHafalan::query()->where('tingkat_id', $tingkat->id)->select('tahun_ajaran_id'))
            ->orderByDesc('tanggal_mulai')
            ->first();
    }

    /**
     * Menyalin bagian dan butir aktif satu kelompok dari tahun sumber.
     */
    private function salin(TahunAjaran $sumber, TahunAjaran $tujuan, Tingkat $tingkat): void
    {
        $bagian = BagianHafalan::query()->where('tahun_ajaran_id', $sumber->id)->where('tingkat_id', $tingkat->id)->orderBy('urutan')->get();

        foreach ($bagian as $lama) {
            $baru = BagianHafalan::query()->create(['tahun_ajaran_id' => $tujuan->id, 'tingkat_id' => $tingkat->id, 'kode' => $lama->kode, 'nama' => $lama->nama, 'urutan' => $lama->urutan]);

            foreach ($lama->butir()->where('aktif', true)->get() as $butir) {
                $baru->butir()->create(['teks' => $butir->teks, 'urutan' => $butir->urutan, 'aktif' => true]);
            }
        }
    }

    /**
     * Mengisi satu kelompok dari isi bawaan.
     */
    private function isiBawaan(TahunAjaran $tujuan, Tingkat $tingkat): void
    {
        foreach (TemplateHafalanBawaan::bagian() as $urutan => $bagian) {
            $baru = BagianHafalan::query()->create(['tahun_ajaran_id' => $tujuan->id, 'tingkat_id' => $tingkat->id, 'kode' => $bagian['kode'], 'nama' => $bagian['nama'], 'urutan' => $urutan + 1]);

            foreach ($bagian['butir'] as $nomor => $teks) {
                $baru->butir()->create(['teks' => $teks, 'urutan' => $nomor + 1, 'aktif' => true]);
            }
        }
    }
}
