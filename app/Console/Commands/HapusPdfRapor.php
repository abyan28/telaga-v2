<?php

namespace App\Console\Commands;

use App\Support\Rapor\PdfKelas;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Perintah setiap jam: menghapus PDF rapor satu kelas yang lebih dari 24 jam (arsi 3 dan 6).
 */
#[Signature('telaga:hapus-pdf-rapor')]
#[Description('Menghapus PDF rapor satu kelas yang lebih dari 24 jam')]
class HapusPdfRapor extends Command
{
    /**
     * Menghapus berkas lama dan mencetak jumlahnya.
     */
    public function handle(PdfKelas $pdfKelas): int
    {
        $this->info("{$pdfKelas->hapusKedaluwarsa()} berkas dihapus.");

        return self::SUCCESS;
    }
}
