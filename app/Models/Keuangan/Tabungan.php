<?php

namespace App\Models\Keuangan;

use App\Models\Kesiswaan\Murid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Rekening tabungan satu murid (db tabungan). Dibuat saat pertama dibutuhkan lewat
 * `App\Support\Keuangan\BukuTabungan::rekening()`. `saldo` hanya diubah BukuTabungan bersama baris mutasinya.
 *
 * @property int $id
 * @property int $murid_id
 * @property int $saldo
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('tabungan')]
#[Fillable(['murid_id', 'saldo'])]
class Tabungan extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['saldo' => 'integer'];
    }

    /**
     * Murid pemilik rekening.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Baris buku besar rekening ini.
     *
     * @return HasMany<MutasiTabungan, $this>
     */
    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiTabungan::class, 'tabungan_id');
    }
}
