<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model data akademik/akses: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class Ruangan extends Model
{
    protected $table = 'ruangan';

    protected $primaryKey = 'id_ruangan';

    protected $guarded = [];
}
