<?php

namespace App\Models;

use Database\Factories\OrangFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Model infrastruktur: diisi lewat layanan terkontrol, bukan langsung dari input permintaan.
 */
class Orang extends Model
{
    /** @use HasFactory<OrangFactory> */
    use HasFactory;

    protected $table = 'orang';

    protected $primaryKey = 'id_orang';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    /**
     * @return HasOne<Pengguna, $this>
     */
    public function pengguna(): HasOne
    {
        return $this->hasOne(Pengguna::class, 'id_orang', 'id_orang');
    }

    /**
     * @return HasOne<ProfilWali, $this>
     */
    public function profilWali(): HasOne
    {
        return $this->hasOne(ProfilWali::class, 'id_orang', 'id_orang');
    }

    /**
     * @return HasOne<Siswa, $this>
     */
    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class, 'id_orang', 'id_orang');
    }

    /**
     * @return HasOne<Pegawai, $this>
     */
    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class, 'id_orang', 'id_orang');
    }
}
