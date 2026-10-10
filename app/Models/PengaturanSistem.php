<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class PengaturanSistem extends Model
{
    protected $table = 'pengaturan_sistem';

    protected $primaryKey = 'kunci';

    protected $guarded = [];

    protected $keyType = 'string';

    public $incrementing = false;

    const CREATED_AT = null;
}
