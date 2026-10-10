<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class UndanganPengguna extends Model
{
    protected $table = 'undangan_pengguna';

    protected $primaryKey = 'id_undangan_pengguna';

    protected $guarded = [];

    const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'berlaku_sampai' => 'datetime',
            'dipakai_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Orang, $this>
     */
    public function orang(): BelongsTo
    {
        return $this->belongsTo(Orang::class, 'id_orang', 'id_orang');
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role', 'id_role');
    }
}
