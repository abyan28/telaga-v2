<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model data akademik/akses: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class JenisPenugasan extends Model
{
    protected $table = 'jenis_penugasan';

    protected $primaryKey = 'id_jenis_penugasan';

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
