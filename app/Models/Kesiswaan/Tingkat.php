<?php

namespace App\Models\Kesiswaan;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tingkat kelas (alur 4): Kelompok A dan Kelompok B. Tingkat dengan urutan terbesar adalah tingkat akhir.
 *
 * @property int $id
 * @property string $kode
 * @property string $nama
 * @property int $urutan
 */
#[Table('tingkat')]
#[Fillable(['kode', 'nama', 'urutan'])]
class Tingkat extends Model
{
    /**
     * Kelas yang bertingkat ini.
     *
     * @return HasMany<Kelas, $this>
     */
    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'tingkat_id');
    }

    /**
     * Tingkat akhir: murid yang menyelesaikannya Lulus.
     */
    public function adalahAkhir(): bool
    {
        return $this->urutan === (int) self::query()->max('urutan');
    }

    /**
     * Tingkat sesudah tingkat ini (urutan terkecil di atasnya), tujuan murid yang naik. Null untuk tingkat akhir.
     */
    public function berikutnya(): ?self
    {
        return self::query()->where('urutan', '>', $this->urutan)->orderBy('urutan')->first();
    }
}
