<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Kolom `slug` berisi kode acak 12 huruf kecil dan angka, dipakai di alamat yang dibuka wali agar tidak dapat ditebak
 * dengan mengubah angka id. Model dengan trait ini memakai kolom `slug` (CHAR 12, unik).
 */
trait PunyaSlugAcak
{
    /**
     * Baris baru otomatis diberi slug acak yang belum dipakai. Dipasang di penyisipan (bukan event `creating`), agar tetap
     * terisi saat seeder berjalan tanpa event model.
     */
    protected function performInsert(Builder $query): bool
    {
        if (empty($this->slug)) {
            do {
                $slug = Str::lower(Str::random(12));
            } while (static::query()->where('slug', $slug)->exists());

            $this->slug = $slug;
        }

        return parent::performInsert($query);
    }
}
