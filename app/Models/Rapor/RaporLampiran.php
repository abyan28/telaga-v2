<?php

namespace App\Models\Rapor;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Capaian dan foto satu dimensi profil lulusan di lampiran rapor (alur 9, db rapor_lampiran).
 *
 * @property int $id
 * @property int $rapor_id
 * @property int $dimensi_id
 * @property string|null $capaian
 * @property int|null $foto_kegiatan_id
 */
#[Table('rapor_lampiran')]
#[Fillable(['rapor_id', 'dimensi_id', 'capaian', 'foto_kegiatan_id'])]
class RaporLampiran extends Model
{
    /**
     * Rapor pemilik baris ini.
     *
     * @return BelongsTo<Rapor, $this>
     */
    public function rapor(): BelongsTo
    {
        return $this->belongsTo(Rapor::class, 'rapor_id');
    }

    /**
     * Dimensi profil lulusan.
     *
     * @return BelongsTo<DaftarRapor, $this>
     */
    public function dimensi(): BelongsTo
    {
        return $this->belongsTo(DaftarRapor::class, 'dimensi_id');
    }

    /**
     * Foto dari galeri kegiatan kelas, atau kosong.
     *
     * @return BelongsTo<FotoKegiatan, $this>
     */
    public function foto(): BelongsTo
    {
        return $this->belongsTo(FotoKegiatan::class, 'foto_kegiatan_id');
    }
}
