<?php

namespace App\Models\Rapor;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Predikat dan deskripsi satu aspek Panca Cinta pada satu rapor (alur 9, db rapor_panca_cinta).
 *
 * @property int $id
 * @property int $rapor_id
 * @property int $aspek_id
 * @property int|null $predikat_id
 * @property string|null $deskripsi
 */
#[Table('rapor_panca_cinta')]
#[Fillable(['rapor_id', 'aspek_id', 'predikat_id', 'deskripsi'])]
class RaporPancaCinta extends Model
{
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
     * Aspek Panca Cinta.
     *
     * @return BelongsTo<DaftarRapor, $this>
     */
    public function aspek(): BelongsTo
    {
        return $this->belongsTo(DaftarRapor::class, 'aspek_id');
    }

    /**
     * Predikat yang dipilih.
     *
     * @return BelongsTo<DaftarRapor, $this>
     */
    public function predikat(): BelongsTo
    {
        return $this->belongsTo(DaftarRapor::class, 'predikat_id');
    }
}
