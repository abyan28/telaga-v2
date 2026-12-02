<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Tugas harian: menghapus notifikasi di sistem yang dibuat lebih dari 12 bulan lalu (alur 12, arsi 3).
 * Data asalnya, misalnya pembayaran atau rapor, tetap tersimpan. Tidak dicatat di log.
 */
#[Signature('telaga:hapus-notifikasi-lama')]
#[Description('Menghapus notifikasi di sistem yang berumur lebih dari 12 bulan')]
class HapusNotifikasiLama extends Command
{
    /** Umur paling lama notifikasi, dalam bulan. */
    public const UMUR_BULAN = 12;

    /**
     * Menghapus notifikasi yang dibuat sebelum batas umur. Aman dijalankan berulang.
     */
    public function handle(): int
    {
        $jumlah = DB::table('notifications')->where('created_at', '<', now()->subMonths(self::UMUR_BULAN))->delete();

        $this->info("{$jumlah} notifikasi lama dihapus.");

        return self::SUCCESS;
    }
}
