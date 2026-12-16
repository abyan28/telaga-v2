<?php

namespace App\Console\Commands;

use App\Actions\Sistem\SiapkanDataUji;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Perintah pengembang: menyiapkan keadaan data yang bergantung pada waktu untuk pengujian manual (bagian N).
 */
#[Signature('telaga:siapkan-uji {butir? : Kode butir, misalnya N1} {--pulihkan : Mengembalikan tanggal asli yang diubah butir itu}')]
#[Description('Menyiapkan data uji yang bergantung pada waktu untuk pengujian manual (hanya di komputer pengembang)')]
class SiapkanUji extends Command
{
    /**
     * Menjalankan satu butir dan menampilkan hasilnya. Tanpa butir, menampilkan daftar butir.
     */
    public function handle(SiapkanDataUji $aksi): int
    {
        $butir = strtoupper((string) $this->argument('butir'));

        if ($butir === '') {
            foreach (SiapkanDataUji::BUTIR as $kode => $isi) {
                $this->line("{$kode}  {$isi}");
            }

            return self::SUCCESS;
        }

        try {
            $baris = $aksi->handle($butir, (bool) $this->option('pulihkan'));
        } catch (Throwable $galat) {
            $this->error($galat->getMessage());

            return self::FAILURE;
        }

        foreach ($baris as $isi) {
            $this->line($isi);
        }

        return self::SUCCESS;
    }
}
