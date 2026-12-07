<?php

namespace App\Models\Rapor;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu butir hafalan yang dinilai (alur 9, Rapor hafalan). Butir yang sudah dinilai hanya dinonaktifkan.
 *
 * @property int $id
 * @property int $bagian_hafalan_id
 * @property string $teks
 * @property int $urutan
 * @property bool $aktif
 */
#[Table('butir_hafalan')]
#[Fillable(['bagian_hafalan_id', 'teks', 'urutan', 'aktif'])]
class ButirHafalan extends Model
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
     * @return BelongsTo<BagianHafalan, $this>
     */
    public function bagian(): BelongsTo
    {
        return $this->belongsTo(BagianHafalan::class, 'bagian_hafalan_id');
    }

    /**
     * Hanya butir yang aktif.
     *
     * @param  Builder<ButirHafalan>  $query
     * @return Builder<ButirHafalan>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}
