<?php

namespace App\Console\Commands;

use App\Support\Pengaturan;
use App\Support\Rapor\ContohRapor as DataContohRapor;
use App\Support\Rapor\RaporPdf;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Menulis contoh PDF rapor dari data contoh karangan untuk dicocokkan dengan template (spec 7.1).
 */
#[Signature('telaga:contoh-rapor {--ke= : Lokasi berkas PDF, bawaannya storage/app/contoh/rapor-contoh.pdf}')]
#[Description('Menulis contoh PDF rapor dari data contoh untuk dicocokkan dengan template')]
class ContohRapor extends Command
{
    /**
     * Membuat PDF contoh lalu mencetak lokasinya.
     */
    public function handle(Pengaturan $pengaturan): int
    {
        $tujuan = (string) ($this->option('ke') ?: storage_path('app/contoh/rapor-contoh.pdf'));

        File::ensureDirectoryExists(dirname($tujuan));
        File::put($tujuan, RaporPdf::buat(DataContohRapor::isi($pengaturan))->output());

        $this->info('Contoh rapor ditulis ke '.$tujuan);

        return self::SUCCESS;
    }
}
