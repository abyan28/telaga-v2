<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class ProfilSekolah extends Model
{
    protected $table = 'profil_sekolah';

    protected $primaryKey = 'id_profil_sekolah';

    protected $guarded = [];
}
