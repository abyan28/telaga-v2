<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class Permission extends Model
{
    protected $table = 'permission';

    protected $primaryKey = 'id_permission';

    protected $guarded = [];
}
