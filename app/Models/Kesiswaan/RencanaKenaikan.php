<?php

namespace App\Models\Kesiswaan;

use App\Enums\Kesiswaan\HasilKenaikan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Rencana kenaikan kelas satu murid ke satu tahun ajaran tujuan (alur 4, db rencana_kenaikan).
 * Dibuat lewat App\Actions\Kesiswaan\SimpanRencanaKenaikan dan diterapkan oleh TerapkanRencanaKenaikan
 * saat tahun tujuan diaktifkan.
 *
 * @property int $id
 * @property int $murid_id
 * @property int $tahun_ajaran_id
 * @property HasilKenaikan $hasil
 * @property int|null $kelas_tujuan_id
 * @property Carbon|null $diterapkan_pada
 */
#[Table('rencana_kenaikan')]
#[Fillable(['murid_id', 'tahun_ajaran_id', 'hasil', 'kelas_tujuan_id', 'diterapkan_pada'])]
class RencanaKenaikan extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['hasil' => HasilKenaikan::class, 'diterapkan_pada' => 'datetime'];
    }

    /**
     * Murid yang direncanakan.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Tahun ajaran tujuan.
     *
     * @return BelongsTo<TahunAjaran, $this>
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Kelas tujuan di tahun ajaran tujuan. Kosong untuk Lulus.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelasTujuan(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_tujuan_id');
    }
}
