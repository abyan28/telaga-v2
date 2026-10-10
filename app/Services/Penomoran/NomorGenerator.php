<?php

namespace App\Services\Penomoran;

use App\Models\Penomoran;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Pengambil nomor urut berikutnya yang aman dari nomor ganda: baris penomoran dikunci
 * (`SELECT ... FOR UPDATE`) di dalam transaksi. `tahun` 0 = tanpa reset tahunan.
 * Nomor yang sudah diambil tidak dipakai ulang walau transaksi pemanggil dibatalkan
 * hanya bila pemanggil mengambil nomor di dalam transaksinya sendiri (rollback ikut membatalkan).
 */
class NomorGenerator
{
    public function berikut(string $kode, int $tahun = 0): int
    {
        return DB::transaction(function () use ($kode, $tahun): int {
            $baris = $this->kunci($kode, $tahun);

            $baru = $baris->nilai_terakhir + 1;
            $baris->forceFill(['nilai_terakhir' => $baru])->save();

            return $baru;
        });
    }

    private function kunci(string $kode, int $tahun): Penomoran
    {
        $cari = fn () => Penomoran::query()->where('kode', $kode)->where('tahun', $tahun)->lockForUpdate()->first();

        $baris = $cari();
        if ($baris !== null) {
            return $baris;
        }

        try {
            Penomoran::query()->create(['kode' => $kode, 'tahun' => $tahun, 'nilai_terakhir' => 0]);
        } catch (QueryException) {
            // permintaan lain sudah membuatnya (UNIQUE kode+tahun); lanjut mengunci baris tersebut
        }

        return $cari() ?? throw new \RuntimeException("Penomoran {$kode}/{$tahun} tidak dapat dibuat.");
    }
}
