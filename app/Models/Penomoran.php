<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class Penomoran extends Model
{
    protected $table = 'penomoran';

    protected $primaryKey = 'id_penomoran';

    protected $guarded = [];
}
