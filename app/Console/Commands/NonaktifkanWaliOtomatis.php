<?php

namespace App\Console\Commands;

use App\Actions\Wali\NonaktifkanWaliOtomatis as AksiNonaktifkan;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Perintah harian: menonaktifkan otomatis akun wali yang semua anaknya sudah tidak bersekolah (alur 3, Penonaktifan).
 */
#[Signature('telaga:nonaktifkan-wali-otomatis')]
#[Description('Menonaktifkan otomatis akun wali yang semua anaknya sudah tidak bersekolah dan tanpa tanggungan, 30 hari setelah syaratnya terpenuhi')]
class NonaktifkanWaliOtomatis extends Command
{
    /**
     * Menjalankan pemeriksaan dan menampilkan ringkasannya.
     */
    public function handle(AksiNonaktifkan $aksi): int
    {
        $hasil = $aksi->handle();

        $this->info("Dinonaktifkan: {$hasil['dinonaktifkan']}, ditandai calon nonaktif: {$hasil['ditandai']}, tanda dikosongkan: {$hasil['dikosongkan']}.");

        return self::SUCCESS;
    }
}
