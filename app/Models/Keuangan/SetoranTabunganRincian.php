<?php

namespace App\Models\Keuangan;

use App\Models\Kesiswaan\Murid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Nominal setoran satu anak dalam satu catatan setoran (db setoran_tabungan_rincian).
 *
 * @property int $id
 * @property int $setoran_tabungan_id
 * @property int $murid_id
 * @property int $nominal_dicatat
 * @property int|null $nominal_diterima
 * @property string|null $keterangan
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('setoran_tabungan_rincian')]
#[Fillable(['setoran_tabungan_id', 'murid_id', 'nominal_dicatat', 'nominal_diterima', 'keterangan'])]
class SetoranTabunganRincian extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['nominal_dicatat' => 'integer', 'nominal_diterima' => 'integer'];
    }

    /**
     * Catatan setoran induknya.
     *
     * @return BelongsTo<SetoranTabungan, $this>
     */
    public function setoran(): BelongsTo
    {
        return $this->belongsTo(SetoranTabungan::class, 'setoran_tabungan_id');
    }

    /**
     * Anak yang menyetor.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }
}
