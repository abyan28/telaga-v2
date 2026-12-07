<?php

namespace App\Models\Rapor;

use App\Enums\Rapor\TingkatCapaian;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tingkat ketercapaian satu butir pada satu rapor (alur 9, db rapor_capaian). Baris hanya ada untuk butir yang sudah dinilai.
 *
 * @property int $id
 * @property int $rapor_id
 * @property int $butir_capaian_id
 * @property TingkatCapaian $tingkat
 */
#[Table('rapor_capaian')]
#[Fillable(['rapor_id', 'butir_capaian_id', 'tingkat'])]
class RaporCapaian extends Model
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

    /**
     * Rapor pemilik baris ini.
     *
     * @return BelongsTo<Rapor, $this>
     */
    public function rapor(): BelongsTo
    {
        return $this->belongsTo(Rapor::class, 'rapor_id');
    }

    /**
     * Butir yang dinilai.
     *
     * @return BelongsTo<ButirCapaian, $this>
     */
    public function butir(): BelongsTo
    {
        return $this->belongsTo(ButirCapaian::class, 'butir_capaian_id');
    }
}
