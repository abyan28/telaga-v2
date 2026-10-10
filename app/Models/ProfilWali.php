<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class ProfilWali extends Model
{
    protected $table = 'profil_wali';

    protected $primaryKey = 'id_profil_wali';

    protected $guarded = [];

    /**
     * @return BelongsTo<Orang, $this>
     */
    public function orang(): BelongsTo
    {
        return $this->belongsTo(Orang::class, 'id_orang', 'id_orang');
    }
}
