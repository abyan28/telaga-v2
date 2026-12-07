<?php

namespace App\Models\Rapor;

use App\Enums\Rapor\TingkatCapaian;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Tingkat ketercapaian satu butir hafalan pada satu rapor hafalan.
 *
 * @property int $id
 * @property int $rapor_id
 * @property int $butir_hafalan_id
 * @property TingkatCapaian $tingkat
 */
#[Table('rapor_hafalan_nilai')]
#[Fillable(['rapor_id', 'butir_hafalan_id', 'tingkat'])]
class RaporHafalanNilai extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tingkat' => TingkatCapaian::class];
    }
}
