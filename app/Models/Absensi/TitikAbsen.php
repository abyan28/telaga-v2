<?php

namespace App\Models\Absensi;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Titik lokasi absen pegawai, misalnya satu per gedung (alur 10, db titik_absen).
 *
 * @property int $id
 * @property string $nama
 * @property float $lintang
 * @property float $bujur
 * @property int $radius
 * @property bool $aktif
 */
#[Table('titik_absen')]
#[Fillable(['nama', 'lintang', 'bujur', 'radius', 'aktif'])]
class TitikAbsen extends Model
{
    /** Radius bawaan dalam meter (alur 10). */
    public const RADIUS_BAWAAN = 20;

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['lintang' => 'float', 'bujur' => 'float', 'radius' => 'integer', 'aktif' => 'boolean'];
    }

    /**
     * Hanya titik yang aktif.
     *
     * @param  Builder<TitikAbsen>  $query
     * @return Builder<TitikAbsen>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Apakah titik sudah dipakai absensi atau perangkat absensi, sehingga tidak boleh dihapus.
     */
    public function sudahDipakai(): bool
    {
        return AbsensiPegawai::query()->where('titik_masuk_id', $this->id)->orWhere('titik_pulang_id', $this->id)->exists()
            || PerangkatAbsen::query()->where('titik_absen_id', $this->id)->exists();
    }
}
