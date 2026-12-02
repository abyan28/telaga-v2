<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\Izin;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Peran;
use App\Models\Sistem\PeranIzin;
use Illuminate\Support\Facades\DB;

/**
 * Memasang enam peran bawaan beserta izin awalnya, untuk pemasangan pertama
 * dan data contoh. Aman dijalankan ulang.
 */
class PasangPeranBawaan
{
    /**
     * Membuat peran bawaan yang belum ada. Peran yang sudah ada tidak diubah izinnya,
     * agar pengaturan Admin tidak tertimpa. Kode izin yang sudah tidak ada di kode
     * dibersihkan dari semua peran.
     */
    public function handle(): void
    {
        DB::transaction(function () {
            foreach (PeranBawaan::cases() as $kode) {
                if (Peran::query()->where('kode', $kode->value)->exists()) {
                    continue;
                }

                $peran = Peran::create([
                    'kode' => $kode,
                    'nama' => $kode->nama(),
                    'dikunci' => $kode->dikunci(),
                ]);

                $peran->barisIzin()->insert(array_map(
                    fn (Izin $izin) => ['peran_id' => $peran->id, 'izin' => $izin->value],
                    $kode->izinBawaan(),
                ));
            }

            PeranIzin::query()
                ->whereNotIn('izin', array_column(Izin::cases(), 'value'))
                ->delete();
        });
    }
}
