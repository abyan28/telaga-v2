<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class Pegawai extends Model
{
    protected $table = 'pegawai';

    protected $primaryKey = 'id_pegawai';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_berakhir' => 'date',
            'dipublikasikan' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Orang, $this>
     */
    public function orang(): BelongsTo
    {
        return $this->belongsTo(Orang::class, 'id_orang', 'id_orang');
    }
}
