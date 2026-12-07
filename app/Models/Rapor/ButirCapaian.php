<?php

namespace App\Models\Rapor;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu butir capaian di bagian rapor (alur 9, db butir_capaian). Butir nonaktif tidak muncul di rapor baru.
 *
 * @property int $id
 * @property int $bagian_capaian_id
 * @property string $teks
 * @property int $urutan
 * @property bool $aktif
 */
#[Table('butir_capaian')]
#[Fillable(['bagian_capaian_id', 'teks', 'urutan', 'aktif'])]
class ButirCapaian extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    /**
     * Bagian pemilik butir ini.
     *
     * @return BelongsTo<BagianCapaian, $this>
     */
    public function bagian(): BelongsTo
    {
        return $this->belongsTo(BagianCapaian::class, 'bagian_capaian_id');
    }

    /**
     * Hanya butir yang aktif.
     *
     * @param  Builder<ButirCapaian>  $query
     * @return Builder<ButirCapaian>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}
