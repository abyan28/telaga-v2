<?php

namespace App\Models\Sistem;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu izin yang dipegang satu peran. Kunci utamanya gabungan (peran_id, izin),
 * jadi baris hanya ditambah atau dihapus lewat query, tidak diubah.
 *
 * @property int $peran_id
 * @property string $izin
 */
#[Table('peran_izin')]
#[Fillable(['peran_id', 'izin'])]
class PeranIzin extends Model
{
    /** Kunci gabungan, tanpa kolom id. */
    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    /**
     * Peran pemilik izin ini.
     *
     * @return BelongsTo<Peran, $this>
     */
    public function peran(): BelongsTo
    {
        return $this->belongsTo(Peran::class, 'peran_id');
    }
}
