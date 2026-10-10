<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class VerifikasiDokumen extends Model
{
    protected $table = 'verifikasi_dokumen';

    protected $primaryKey = 'id_verifikasi_dokumen';

    protected $guarded = [];

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<VersiDokumen, $this>
     */
    public function versi(): BelongsTo
    {
        return $this->belongsTo(VersiDokumen::class, 'id_versi_dokumen', 'id_versi_dokumen');
    }
}
