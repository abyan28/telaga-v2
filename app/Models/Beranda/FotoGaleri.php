<?php

namespace App\Models\Beranda;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Foto galeri kegiatan yang tampil di landing page (alur 13, db foto_galeri). Terpisah dari foto kegiatan rapor.
 *
 * @property int $id
 * @property string $berkas
 * @property int $ukuran
 * @property string $nama_kegiatan
 * @property Carbon $tanggal_kegiatan
 * @property int $diunggah_oleh_id
 */
#[Table('foto_galeri')]
#[Fillable(['berkas', 'ukuran', 'nama_kegiatan', 'tanggal_kegiatan', 'diunggah_oleh_id'])]
class FotoGaleri extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tanggal_kegiatan' => 'date', 'ukuran' => 'integer'];
    }
}
