<?php

namespace App\Console\Commands;

use App\Actions\Keuangan\BuatSppBulanan;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/**
 * Perintah harian: membuat SPP bulan berjalan setelah tanggal di pengaturan tiba, beserta bulan yang terlewat
 * saat server mati (alur 6, arsi 3, spec 3.2).
 */
#[Signature('telaga:buat-spp')]
#[Description('Membuat tagihan SPP bulanan yang sudah waktunya dan belum dibuat')]
class BuatSpp extends Command
{
    /**
     * Menjalankan proses terjadwal dan mencetak jumlah tagihan baru per bulan.
     */
    public function handle(BuatSppBulanan $aksi): int
    {
        try {
            $hasil = $aksi->terjadwal();
        } catch (ValidationException $e) {
            $this->error($e->validator->errors()->first());

            return self::FAILURE;
        }

        if ($hasil === []) {
            $this->info('Belum ada SPP yang perlu dibuat.');

            return self::SUCCESS;
        }

        foreach ($hasil as $bulan => $jumlah) {
            $nama = CarbonImmutable::parse("{$bulan}-01")->locale('id')->translatedFormat('F Y');
            $this->info("SPP {$nama}: {$jumlah} tagihan baru.");
        }

        return self::SUCCESS;
    }
}
