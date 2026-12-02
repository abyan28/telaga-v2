<?php

namespace App\Models\Kesiswaan;

use App\Enums\Kesiswaan\JenisSemester;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu semester dalam tahun ajaran (alur 4). Hari di luar tanggal semester bukan hari efektif absensi.
 *
 * @property int $id
 * @property int $tahun_ajaran_id
 * @property JenisSemester $jenis
 * @property Carbon $tanggal_mulai
 * @property Carbon $tanggal_selesai
 * @property Carbon|null $tanggal_akhir_hitung
 * @property Carbon|null $tanggal_pembagian_rapor
 */
#[Table('semester')]
#[Fillable(['tahun_ajaran_id', 'jenis', 'tanggal_mulai', 'tanggal_selesai', 'tanggal_akhir_hitung', 'tanggal_pembagian_rapor'])]
class Semester extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisSemester::class,
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_akhir_hitung' => 'date',
            'tanggal_pembagian_rapor' => 'date',
        ];
    }

    /**
     * Tahun ajaran pemilik semester ini.
     *
     * @return BelongsTo<TahunAjaran, $this>
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }
}
