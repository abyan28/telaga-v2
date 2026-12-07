<?php

namespace App\Console\Commands;

use App\Actions\Rapor\KabariRaporTerbit;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Perintah harian pukul 06.00: email dan notifikasi rapor pada tanggal pembagian (alur 9, arsi 3).
 */
#[Signature('telaga:kabari-rapor')]
#[Description('Mengabari wali tentang rapor yang sudah masuk tanggal pembagian')]
class KabariRapor extends Command
{
    /**
     * Mengirim kabar dan mencetak jumlah rapornya.
     */
    public function handle(KabariRaporTerbit $aksi): int
    {
        $this->info("{$aksi->handle()} rapor dikabarkan.");

        return self::SUCCESS;
    }
}
