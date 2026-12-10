<?php

namespace App\Console\Commands;

use App\Actions\Absensi\IngatkanAbsenPulang as AksiIngatkan;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Perintah terjadwal: mengingatkan pegawai yang lupa absen pulang (alur 10 dan 12).
 */
#[Signature('telaga:ingatkan-absen-pulang')]
#[Description('Mengirim notifikasi ke pegawai yang sudah absen masuk tetapi belum pulang, satu jam setelah jam pulang resmi')]
class IngatkanAbsenPulang extends Command
{
    /**
     * Menjalankan pemeriksaan dan menampilkan jumlah pegawai yang diingatkan.
     */
    public function handle(AksiIngatkan $aksi): int
    {
        $this->info("Pengingat absen pulang terkirim ke {$aksi->handle()} pegawai.");

        return self::SUCCESS;
    }
}
