<?php

namespace App\Models\Ppdb;

use App\Enums\Ppdb\KodeJenisDokumen;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Data induk jenis dokumen pendaftaran (db jenis_dokumen), misalnya Kartu Keluarga. Tiga jenis bawaan tidak dapat
 * dinonaktifkan atau dihapus. Jenis yang sudah dipakai cukup dinonaktifkan.
 *
 * @property int $id
 * @property string $kode
 * @property string $nama
 * @property bool $aktif
 */
#[Table('jenis_dokumen')]
#[Fillable(['kode', 'nama', 'aktif'])]
class JenisDokumen extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    /**
     * Periode yang mewajibkan dokumen ini.
     *
     * @return BelongsToMany<PeriodePpdb, $this>
     */
    public function periode(): BelongsToMany
    {
        return $this->belongsToMany(PeriodePpdb::class, 'periode_dokumen', 'jenis_dokumen_id', 'periode_ppdb_id');
    }

    /**
     * Dokumen pendaftaran berjenis ini.
     *
     * @return HasMany<DokumenPendaftaran, $this>
     */
    public function dokumenPendaftaran(): HasMany
    {
        return $this->hasMany(DokumenPendaftaran::class, 'jenis_dokumen_id');
    }

    /**
     * Kode bawaan jenis ini, atau null untuk jenis buatan Operator.
     */
    public function kodeBawaan(): ?KodeJenisDokumen
    {
        return KodeJenisDokumen::tryFrom($this->kode);
    }

    /**
     * Jenis bawaan tidak dapat dinonaktifkan atau dihapus.
     */
    public function bawaan(): bool
    {
        return $this->kodeBawaan() !== null;
    }

    /**
     * Apakah jenis ini sudah dipakai periode atau pendaftaran.
     */
    public function sudahDipakai(): bool
    {
        return $this->periode()->exists() || $this->dokumenPendaftaran()->exists();
    }
}
