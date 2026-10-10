<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class Dokumen extends Model
{
    protected $table = 'dokumen';

    protected $primaryKey = 'id_dokumen';

    protected $guarded = [];

    /**
     * @return BelongsTo<JenisDokumen, $this>
     */
    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class, 'id_jenis_dokumen', 'id_jenis_dokumen');
    }

    /**
     * @return HasMany<VersiDokumen, $this>
     */
    public function versi(): HasMany
    {
        return $this->hasMany(VersiDokumen::class, 'id_dokumen', 'id_dokumen');
    }
}
