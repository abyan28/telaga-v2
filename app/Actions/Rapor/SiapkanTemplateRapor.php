<?php

namespace App\Actions\Rapor;

use App\Enums\Rapor\JenisDaftarRapor;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\DaftarRapor;
use App\Support\Rapor\TemplateRaporBawaan;
use Illuminate\Support\Facades\DB;

/**
 * Menyiapkan template rapor (bagian, butir, dan daftar isian) untuk satu tahun ajaran (alur 9, Butir capaian dan daftar
 * isian). Tahun yang sudah punya template dibiarkan. Tahun berikutnya menyalin yang aktif dari tahun sebelumnya yang
 * punya template; jika tidak ada, memakai isi bawaan. Dipanggil dari action yang sudah memeriksa izin, sehingga tidak
 * memeriksa izin dan tidak mencatat log sendiri.
 */
class SiapkanTemplateRapor
{
    /**
     * Mengisi template tahun ajaran. Mengembalikan true jika template baru dibuat.
     */
    public function handle(TahunAjaran $tahun): bool
    {
        return DB::transaction(function () use ($tahun): bool {
            if ($this->sudahAda($tahun)) {
                return false;
            }

            $sumber = TahunAjaran::query()
                ->where('id', '!=', $tahun->id)
                ->where('tanggal_mulai', '<', $tahun->tanggal_mulai->toDateString())
                ->where(fn ($q) => $q->whereHas('bagianCapaian')->orWhereHas('daftarRapor'))
                ->orderByDesc('tanggal_mulai')
                ->first();

            if ($sumber !== null) {
                $this->salin($sumber, $tahun);
            } else {
                $this->isiBawaan($tahun);
            }

            return true;
        });
    }

    /**
     * Apakah tahun ajaran sudah punya bagian atau daftar isian.
     */
    private function sudahAda(TahunAjaran $tahun): bool
    {
        return BagianCapaian::query()->where('tahun_ajaran_id', $tahun->id)->exists()
            || DaftarRapor::query()->where('tahun_ajaran_id', $tahun->id)->exists();
    }

    /**
     * Menyalin bagian, butir aktif, dan daftar isian aktif dari tahun sumber.
     */
    private function salin(TahunAjaran $sumber, TahunAjaran $tujuan): void
    {
        $bagian = BagianCapaian::query()->where('tahun_ajaran_id', $sumber->id)->orderBy('urutan')->get();

        foreach ($bagian as $lama) {
            $baru = BagianCapaian::query()->create([
                'tahun_ajaran_id' => $tujuan->id,
                'kode' => $lama->kode,
                'nama' => $lama->nama,
                'kalimat_capaian_umum' => $lama->kalimat_capaian_umum,
                'urutan' => $lama->urutan,
            ]);

            foreach ($lama->butir()->where('aktif', true)->get() as $butir) {
                $baru->butir()->create(['teks' => $butir->teks, 'urutan' => $butir->urutan, 'aktif' => true]);
            }
        }

        foreach (DaftarRapor::query()->where('tahun_ajaran_id', $sumber->id)->where('aktif', true)->orderBy('id')->get() as $isi) {
            DaftarRapor::query()->create([
                'tahun_ajaran_id' => $tujuan->id,
                'jenis' => $isi->jenis,
                'nama' => $isi->nama,
                'urutan' => $isi->urutan,
                'aktif' => true,
            ]);
        }
    }

    /**
     * Mengisi template dari isi bawaan template 2026/2027.
     */
    private function isiBawaan(TahunAjaran $tujuan): void
    {
        foreach (TemplateRaporBawaan::bagian() as $urutan => $bagian) {
            $baru = BagianCapaian::query()->create([
                'tahun_ajaran_id' => $tujuan->id,
                'kode' => $bagian['kode'],
                'nama' => $bagian['nama'],
                'kalimat_capaian_umum' => $bagian['kalimat_umum'],
                'urutan' => $urutan + 1,
            ]);

            foreach ($bagian['butir'] as $nomor => $teks) {
                $baru->butir()->create(['teks' => $teks, 'urutan' => $nomor + 1, 'aktif' => true]);
            }
        }

        $daftar = [
            [JenisDaftarRapor::AspekPancaCinta, TemplateRaporBawaan::aspekPancaCinta()],
            [JenisDaftarRapor::PredikatPancaCinta, TemplateRaporBawaan::predikatPancaCinta()],
            [JenisDaftarRapor::DimensiProfil, TemplateRaporBawaan::dimensiProfil()],
        ];

        foreach ($daftar as [$jenis, $nama]) {
            foreach ($nama as $nomor => $teks) {
                DaftarRapor::query()->create([
                    'tahun_ajaran_id' => $tujuan->id,
                    'jenis' => $jenis,
                    'nama' => $teks,
                    'urutan' => $nomor + 1,
                    'aktif' => true,
                ]);
            }
        }
    }
}
