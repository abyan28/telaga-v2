<?php

namespace App\Models\Rapor;

use App\Models\Kesiswaan\TahunAjaran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bagian A, B, atau C rapor untuk satu tahun ajaran (alur 9, db bagian_capaian).
 *
 * @property int $id
 * @property int $tahun_ajaran_id
 * @property string $kode
 * @property string $nama
 * @property string $kalimat_capaian_umum
 * @property int $urutan
 */
#[Table('bagian_capaian')]
#[Fillable(['tahun_ajaran_id', 'kode', 'nama', 'kalimat_capaian_umum', 'urutan'])]
class BagianCapaian extends Model
{
    /**
     * Tahun ajaran pemilik bagian ini.
     *
     * @return BelongsTo<TahunAjaran, $this>
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Butir capaian di bagian ini, berurutan.
     *
     * @return HasMany<ButirCapaian, $this>
     */
    public function butir(): HasMany
    {
        return $this->hasMany(ButirCapaian::class, 'bagian_capaian_id')->orderBy('urutan')->orderBy('id');
    }
}
