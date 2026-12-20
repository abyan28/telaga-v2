<?php

namespace App\Console\Commands;

use App\Enums\Kesiswaan\TingkatWilayah;
use App\Models\Kesiswaan\Wilayah;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Alat pengembang: menulis daftar nama kabupaten dan kota (tanpa awalan "Kabupaten" dan "Kota") dari data wilayah
 * ke berkas statis public/data/kota.json. Berkas itu dibaca isian Tempat Lahir (saran kota) saat isian disentuh,
 * sehingga halaman formulir tidak membawa ratusan opsi. Jalankan ulang setelah data wilayah diperbarui.
 */
#[Signature('telaga:buat-daftar-kota {--keluaran= : Jalur berkas hasil, bawaannya public/data/kota.json}')]
#[Description('Menulis daftar kabupaten dan kota dari data wilayah ke berkas statis untuk saran Tempat Lahir')]
class BuatDaftarKotaCommand extends Command
{
    /**
     * Mengambil nama kabupaten dan kota aktif, membuang awalan, lalu menulis daftar terurut tanpa duplikat.
     */
    public function handle(): int
    {
        $daftar = Wilayah::query()
            ->aktif()
            ->tingkat(TingkatWilayah::Kabupaten)
            ->pluck('nama')
            ->map(fn (string $nama): string => trim((string) preg_replace('/^(Kabupaten|Kota)( Administrasi)? /', '', $nama)))
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        if ($daftar === []) {
            $this->error('Data wilayah kosong. Jalankan php artisan telaga:muat-wilayah lebih dulu.');

            return self::FAILURE;
        }

        $jalur = (string) ($this->option('keluaran') ?: public_path('data/kota.json'));
        $folder = dirname($jalur);

        if (! is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        file_put_contents($jalur, json_encode($daftar, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->info(count($daftar).' kota ditulis ke '.$jalur);

        return self::SUCCESS;
    }
}
