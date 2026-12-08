<?php

namespace App\Models\Surat;

use App\Enums\Surat\SumberDataSurat;
use App\Enums\Surat\UkuranKertas;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jenis surat beserta templatenya (alur 11, db jenis_surat).
 *
 * @property int $id
 * @property string $nama
 * @property string $kode
 * @property SumberDataSurat $sumber_data
 * @property string $template
 * @property UkuranKertas $ukuran_kertas
 * @property bool $aktif
 */
#[Table('jenis_surat')]
#[Fillable(['nama', 'kode', 'sumber_data', 'template', 'ukuran_kertas', 'aktif'])]
class JenisSurat extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sumber_data' => SumberDataSurat::class, 'ukuran_kertas' => UkuranKertas::class, 'aktif' => 'boolean'];
    }

    /** @return HasMany<Surat, $this> */
    public function surat(): HasMany
    {
        return $this->hasMany(Surat::class, 'jenis_surat_id');
    }

    /**
     * Apakah sudah ada surat dari jenis ini.
     */
    public function sudahDipakai(): bool
    {
        return $this->surat()->exists();
    }
}
