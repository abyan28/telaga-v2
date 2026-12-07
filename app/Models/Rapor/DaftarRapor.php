<?php

namespace App\Models\Rapor;

use App\Enums\Rapor\JenisDaftarRapor;
use App\Models\Kesiswaan\TahunAjaran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isian rapor satu tahun ajaran: aspek Panca Cinta, predikat Panca Cinta, atau dimensi profil lulusan (alur 9, db daftar_rapor).
 *
 * @property int $id
 * @property int $tahun_ajaran_id
 * @property JenisDaftarRapor $jenis
 * @property string $nama
 * @property int $urutan
 * @property bool $aktif
 */
#[Table('daftar_rapor')]
#[Fillable(['tahun_ajaran_id', 'jenis', 'nama', 'urutan', 'aktif'])]
class DaftarRapor extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['jenis' => JenisDaftarRapor::class, 'aktif' => 'boolean'];
    }

    /**
     * Tahun ajaran pemilik isian ini.
     *
     * @return BelongsTo<TahunAjaran, $this>
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Hanya isian yang aktif.
     *
     * @param  Builder<DaftarRapor>  $query
     * @return Builder<DaftarRapor>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Isian berjenis tertentu, berurutan.
     *
     * @param  Builder<DaftarRapor>  $query
     * @return Builder<DaftarRapor>
     */
    public function scopeJenis(Builder $query, JenisDaftarRapor $jenis): Builder
    {
        return $query->where('jenis', $jenis->value)->orderBy('urutan')->orderBy('id');
    }
}
