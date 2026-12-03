<?php

namespace App\Console\Commands;

use App\Actions\Kesiswaan\IngatkanAktivasiTahunAjaran as AksiIngatkan;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Perintah harian: mengingatkan Operator bahwa tahun ajaran berikutnya belum diaktifkan (alur 4, spec 2.6).
 */
#[Signature('telaga:ingatkan-aktivasi-tahun-ajaran')]
#[Description('Mengirim notifikasi pengingat 14 hari sebelum tahun ajaran berikutnya mulai, dan setiap hari setelah tanggal mulainya lewat selama belum diaktifkan')]
class IngatkanAktivasiTahunAjaran extends Command
{
    /**
     * Menjalankan pemeriksaan dan menampilkan jumlah akun yang diingatkan.
     */
    public function handle(AksiIngatkan $aksi): int
    {
        $this->info("Pengingat aktivasi tahun ajaran terkirim ke {$aksi->handle()} akun.");

        return self::SUCCESS;
    }
}
