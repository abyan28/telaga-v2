<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class RiwayatPengaturanSistem extends Model
{
    protected $table = 'riwayat_pengaturan_sistem';

    protected $primaryKey = 'id_riwayat';

    protected $guarded = [];

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }
}
