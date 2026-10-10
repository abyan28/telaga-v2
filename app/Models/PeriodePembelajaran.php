<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model data akademik/akses: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class PeriodePembelajaran extends Model
{
    protected $table = 'periode_pembelajaran';

    protected $primaryKey = 'id_periode_pembelajaran';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_cutoff_rapor' => 'date',
        ];
    }
}
