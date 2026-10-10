<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $berlaku_sampai
 * @property int $percobaan
 * @property string $kode_hash
 *
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class KodeVerifikasi extends Model
{
    protected $table = 'kode_verifikasi';

    protected $primaryKey = 'id_kode_verifikasi';

    protected $guarded = [];

    const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'berlaku_sampai' => 'datetime',
            'dikirim_pada' => 'datetime',
            'dikonsumsi_pada' => 'datetime',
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
