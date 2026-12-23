<?php

namespace App\Models\Pengumuman;

use App\Models\Concerns\PunyaSlugAcak;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu lampiran pengumuman, gambar atau PDF (db lampiran_pengumuman). Berkasnya privat.
 *
 * @property int $id
 * @property int $pengumuman_id
 * @property string $berkas
 * @property string $nama_berkas_asli
 * @property string $jenis_berkas
 * @property int $ukuran
 * @property int $urutan
 * @property string $slug
 */
#[Table('lampiran_pengumuman')]
#[Fillable(['pengumuman_id', 'berkas', 'nama_berkas_asli', 'jenis_berkas', 'ukuran', 'urutan'])]
class LampiranPengumuman extends Model
{
    use PunyaSlugAcak;

    /**
     * Pengumuman pemilik lampiran.
     *
     * @return BelongsTo<Pengumuman, $this>
     */
    public function pengumuman(): BelongsTo
    {
        return $this->belongsTo(Pengumuman::class, 'pengumuman_id');
    }

    /**
     * Apakah lampiran ini PDF, bukan gambar.
     */
    public function pdf(): bool
    {
        return $this->jenis_berkas === 'application/pdf';
    }
}
