<?php

namespace App\Models\Rapor;

use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bagian rapor hafalan (misalnya A. Surat Pendek) untuk satu tingkat pada satu tahun ajaran (alur 9, Rapor hafalan).
 *
 * @property int $id
 * @property int $tahun_ajaran_id
 * @property int $tingkat_id
 * @property string $kode
 * @property string $nama
 * @property int $urutan
 */
#[Table('bagian_hafalan')]
#[Fillable(['tahun_ajaran_id', 'tingkat_id', 'kode', 'nama', 'urutan'])]
class BagianHafalan extends Model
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
     * Kelompok (tingkat) yang memakai bagian ini.
     *
     * @return BelongsTo<Tingkat, $this>
     */
    public function tingkat(): BelongsTo
    {
        return $this->belongsTo(Tingkat::class, 'tingkat_id');
    }

    /**
     * Butir hafalan di bagian ini, berurutan.
     *
     * @return HasMany<ButirHafalan, $this>
     */
    public function butir(): HasMany
    {
        return $this->hasMany(ButirHafalan::class, 'bagian_hafalan_id')->orderBy('urutan')->orderBy('id');
    }
}
