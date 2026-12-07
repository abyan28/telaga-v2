<?php

namespace App\Console\Commands;

use App\Support\Rapor\BerkasBukuInduk;
use App\Support\Rapor\PdfKelas;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Perintah setiap jam: menghapus PDF rapor satu kelas dan buku induk yang lebih dari 24 jam (arsi 3 dan 6).
 */
#[Signature('telaga:hapus-pdf-rapor')]
#[Description('Menghapus PDF rapor satu kelas dan buku induk yang lebih dari 24 jam')]
class HapusPdfRapor extends Command
{
    /**
     * Menghapus berkas lama dan mencetak jumlahnya.
     */
    public function handle(PdfKelas $pdfKelas, BerkasBukuInduk $bukuInduk): int
    {
        $jumlah = $pdfKelas->hapusKedaluwarsa() + $bukuInduk->hapusKedaluwarsa();
        $this->info("{$jumlah} berkas dihapus.");

        return self::SUCCESS;
    }
}
