<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class VersiDokumen extends Model
{
    protected $table = 'versi_dokumen';

    protected $primaryKey = 'id_versi_dokumen';

    protected $guarded = [];

    /**
     * @return BelongsTo<Dokumen, $this>
     */
    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'id_dokumen', 'id_dokumen');
    }

    /**
     * @return HasMany<VerifikasiDokumen, $this>
     */
    public function verifikasi(): HasMany
    {
        return $this->hasMany(VerifikasiDokumen::class, 'id_versi_dokumen', 'id_versi_dokumen');
    }
}
