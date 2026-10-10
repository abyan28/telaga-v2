<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class JenisDokumen extends Model
{
    protected $table = 'jenis_dokumen';

    protected $primaryKey = 'id_jenis_dokumen';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }
}
