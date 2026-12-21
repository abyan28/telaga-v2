<?php

namespace App\Models\Absensi;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Jenis ketidakhadiran pegawai, misalnya Sakit atau Cuti melahirkan (alur 10, db jenis_ketidakhadiran). Kolom rekap dan
 * pilihan mengikuti urutan dibuat (`id`).
 *
 * @property int $id
 * @property string $nama
 * @property int|null $batas_hari_tanpa_bukti
 * @property bool $aktif
 */
#[Table('jenis_ketidakhadiran')]
#[Fillable(['nama', 'batas_hari_tanpa_bukti', 'aktif'])]
class JenisKetidakhadiran extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['batas_hari_tanpa_bukti' => 'integer', 'aktif' => 'boolean'];
    }

    /**
     * Hanya jenis yang aktif, menurut urutan dibuat.
     *
     * @param  Builder<JenisKetidakhadiran>  $query
     * @return Builder<JenisKetidakhadiran>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true)->orderBy('id');
    }

    /**
     * Pilihan jenis aktif untuk isian.
     *
     * @return array<int, string>
     */
    public static function pilihan(): array
    {
        return self::query()->aktif()->pluck('nama', 'id')->all();
    }

    /**
     * Apakah jenis sudah dipakai catatan atau pengajuan, sehingga tidak boleh dihapus.
     */
    public function sudahDipakai(): bool
    {
        return AbsensiPegawai::query()->where('jenis_ketidakhadiran_id', $this->id)->exists()
            || PengajuanKetidakhadiran::query()->where('jenis_ketidakhadiran_id', $this->id)->exists();
    }
}
