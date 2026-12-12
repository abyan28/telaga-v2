<?php

namespace App\Models\Concerns;

use App\Support\Teks\HurufKapital;

/**
 * Merapikan huruf kapital kolom yang disebut `kolomHurufKapital()` setiap kali kolom itu diisi baru atau diubah,
 * dari formulir maupun impor. Isian lama yang tidak disentuh dibiarkan.
 */
trait RapikanHurufKapital
{
    /**
     * Kolom teks berisi nama orang, tempat, alamat, jabatan, atau sekolah.
     *
     * @return list<string>
     */
    abstract protected function kolomHurufKapital(): array;

    /**
     * Memasang perapian sebelum model disimpan.
     */
    public static function bootRapikanHurufKapital(): void
    {
        static::saving(function (self $model): void {
            foreach ($model->kolomHurufKapital() as $kolom) {
                $nilai = $model->getAttributes()[$kolom] ?? null;

                if (is_string($nilai) && $model->isDirty($kolom)) {
                    $model->setAttribute($kolom, HurufKapital::rapikan($nilai));
                }
            }
        });
    }
}
