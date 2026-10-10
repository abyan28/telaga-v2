<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class TokenResetKataSandi extends Model
{
    protected $table = 'token_reset_kata_sandi';

    protected $primaryKey = 'id_token_reset_kata_sandi';

    protected $guarded = [];

    const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'berlaku_sampai' => 'datetime',
            'digunakan_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pengguna, $this>
     */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
