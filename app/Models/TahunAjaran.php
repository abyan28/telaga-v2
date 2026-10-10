<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model data akademik/akses: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';

    protected $primaryKey = 'id_tahun_ajaran';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }
}
