<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class RiwayatPengirimanEmail extends Model
{
    protected $table = 'riwayat_pengiriman_email';

    protected $primaryKey = 'id_riwayat_pengiriman_email';

    protected $guarded = [];
}
