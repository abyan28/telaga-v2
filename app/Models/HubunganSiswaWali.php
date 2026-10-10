<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model data akademik/akses: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class HubunganSiswaWali extends Model
{
    protected $table = 'hubungan_siswa_wali';

    protected $primaryKey = 'id_hubungan_siswa_wali';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'wali_utama' => 'boolean',
            'kontak_darurat' => 'boolean',
            'diverifikasi_pada' => 'datetime',
        ];
    }
}
