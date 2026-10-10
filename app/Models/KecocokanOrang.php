<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class KecocokanOrang extends Model
{
    protected $table = 'kecocokan_orang';

    protected $primaryKey = 'id_kecocokan_orang';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ditinjau_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Orang, $this>
     */
    public function orangBaru(): BelongsTo
    {
        return $this->belongsTo(Orang::class, 'id_orang_baru', 'id_orang');
    }

    /**
     * @return BelongsTo<Orang, $this>
     */
    public function orangKandidat(): BelongsTo
    {
        return $this->belongsTo(Orang::class, 'id_orang_kandidat', 'id_orang');
    }
}
