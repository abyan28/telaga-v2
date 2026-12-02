<?php

namespace Database\Seeders;

use App\Actions\Sistem\PasangPeranBawaan;
use Illuminate\Database\Seeder;

/**
 * Mengisi peran dan izin bawaan. Boleh dijalankan di produksi (arsi 9):
 * php artisan db:seed --class=PeranBawaanSeeder --force
 */
class PeranBawaanSeeder extends Seeder
{
    /**
     * Memasang peran bawaan yang belum ada. Aman dijalankan ulang.
     */
    public function run(PasangPeranBawaan $pasang): void
    {
        $pasang->handle();
    }
}
