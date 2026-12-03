<?php

namespace App\Models\Keuangan;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bagian satu pembayaran yang masuk ke satu tagihan (db pembayaran_tagihan).
 *
 * @property int $id
 * @property int $pembayaran_id
 * @property int $tagihan_id
 * @property int $jumlah
 */
#[Table('pembayaran_tagihan')]
#[Fillable(['pembayaran_id', 'tagihan_id', 'jumlah'])]
class PembayaranTagihan extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['jumlah' => 'integer'];
    }

    /**
     * Pembayaran asal bagian ini.
     *
     * @return BelongsTo<Pembayaran, $this>
     */
    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'pembayaran_id');
    }

    /**
     * Tagihan yang dibayar.
     *
     * @return BelongsTo<Tagihan, $this>
     */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }
}
