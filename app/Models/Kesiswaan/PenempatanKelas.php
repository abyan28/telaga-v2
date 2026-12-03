<?php

namespace App\Models\Kesiswaan;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Riwayat kelas seorang murid (alur 4). Tanggal selesai adalah hari terakhir murid di kelas itu,
 * dan kosong berarti masih berlaku. Pada satu tanggal, seorang murid hanya punya satu penempatan.
 *
 * @property int $id
 * @property int $murid_id
 * @property int $kelas_id
 * @property Carbon $tanggal_mulai
 * @property Carbon|null $tanggal_selesai
 */
#[Table('penempatan_kelas')]
#[Fillable(['murid_id', 'kelas_id', 'tanggal_mulai', 'tanggal_selesai'])]
class PenempatanKelas extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];
    }

    /**
     * Murid yang ditempatkan.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Kelas tempat murid ditempatkan.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Penempatan yang berlaku pada satu tanggal: sudah mulai, dan belum selesai atau selesai pada tanggal itu
     * atau sesudahnya.
     *
     * @param  Builder<PenempatanKelas>  $query
     * @return Builder<PenempatanKelas>
     */
    public function scopeBerlakuPada(Builder $query, CarbonInterface $pada): Builder
    {
        $tanggal = $pada->toDateString();

        return $query->where('tanggal_mulai', '<=', $tanggal)
            ->where(fn (Builder $selesai) => $selesai->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $tanggal));
    }

    /**
     * Penempatan yang tumpang tindih dengan satu rentang tanggal. Tanggal selesai kosong berarti tanpa batas.
     *
     * @param  Builder<PenempatanKelas>  $query
     * @return Builder<PenempatanKelas>
     */
    public function scopeBertumpuk(Builder $query, CarbonInterface $mulai, ?CarbonInterface $selesai = null): Builder
    {
        return $query
            ->when($selesai !== null, fn (Builder $q) => $q->where('tanggal_mulai', '<=', $selesai?->toDateString()))
            ->where(fn (Builder $q) => $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $mulai->toDateString()));
    }
}
