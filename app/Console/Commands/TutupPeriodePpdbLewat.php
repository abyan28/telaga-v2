<?php

namespace App\Console\Commands;

use App\Actions\Ppdb\TutupPeriodeLewatTanggal;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Perintah harian: menutup periode PPDB Dibuka yang tanggal tutupnya sudah lewat (alur 5, Periode PPDB; spec 4.1).
 */
#[Signature('telaga:tutup-periode-ppdb')]
#[Description('Menutup periode PPDB yang tanggal tutupnya sudah lewat')]
class TutupPeriodePpdbLewat extends Command
{
    /**
     * Menjalankan penutupan dan mencetak periode yang ditutup.
     */
    public function handle(TutupPeriodeLewatTanggal $aksi): int
    {
        $hasil = $aksi->handle();

        if ($hasil === []) {
            $this->info('Tidak ada periode PPDB yang perlu ditutup.');

            return self::SUCCESS;
        }

        foreach ($hasil as $nama) {
            $this->info("{$nama} ditutup.");
        }

        return self::SUCCESS;
    }
}
