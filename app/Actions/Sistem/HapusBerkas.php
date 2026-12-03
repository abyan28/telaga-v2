<?php

namespace App\Actions\Sistem;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus berkas dari disk setelah transaksi pemanggil berhasil, supaya baris yang gagal dihapus
 * tidak kehilangan berkasnya.
 */
class HapusBerkas
{
    /**
     * Menjadwalkan penghapusan berkas di disk (segera jika tidak sedang dalam transaksi).
     */
    public function handle(string $disk, ?string $lokasi): void
    {
        if (blank($lokasi)) {
            return;
        }

        DB::afterCommit(fn () => Storage::disk($disk)->delete($lokasi));
    }
}
