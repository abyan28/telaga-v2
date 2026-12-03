<?php

namespace App\Console\Commands;

use App\Actions\Kesiswaan\MuatWilayah;
use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Memuat atau memperbarui tabel wilayah dari CSV di repositori. Dijalankan sekali saat pemasangan,
 * dan lagi saat berkas data diganti dengan Kepmendagri yang baru (docs/arsitektur.md bagian 8).
 */
#[Signature('telaga:muat-wilayah {--berkas= : Jalur CSV lain, bawaannya database/data/wilayah-kepmendagri-2025.csv}')]
#[Description('Memuat atau memperbarui data wilayah Kepmendagri dari berkas CSV')]
class MuatWilayahCommand extends Command
{
    /** Berkas data wilayah di repositori. Versi sumbernya tertulis di namanya. */
    public const BERKAS_BAWAAN = 'database/data/wilayah-kepmendagri-2025.csv';

    /**
     * Memuat CSV lalu mencatat satu baris log berisi jumlah yang ditambah, diperbarui, dan dinonaktifkan.
     */
    public function handle(MuatWilayah $muat, CatatLog $catat): int
    {
        $jalur = (string) ($this->option('berkas') ?: base_path(self::BERKAS_BAWAAN));

        try {
            $hasil = $muat->handle($jalur);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $catat->handle(
            AksiLog::WilayahMuat,
            'memuat data wilayah dari '.basename($jalur),
            dataTambahan: $hasil,
        );

        $this->info("Wilayah dimuat: {$hasil['ditambah']} ditambah, {$hasil['diperbarui']} diperbarui, {$hasil['dinonaktifkan']} dinonaktifkan.");

        return self::SUCCESS;
    }
}
