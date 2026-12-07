<?php

namespace App\Models\Absensi;

use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu hari libur atau rentang hari libur sekolah (alur 8, db hari_libur). Berlaku untuk semua kelas.
 *
 * @property int $id
 * @property Carbon $tanggal_mulai
 * @property Carbon $tanggal_selesai
 * @property string $keterangan
 * @property bool $pegawai_tetap_masuk
 * @property int $dibuat_oleh_id
 */
#[Table('hari_libur')]
#[Fillable(['tanggal_mulai', 'tanggal_selesai', 'keterangan', 'pegawai_tetap_masuk', 'dibuat_oleh_id'])]
class HariLibur extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'pegawai_tetap_masuk' => 'boolean',
        ];
    }

    /**
     * Akun yang mencatat hari libur ini.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dibuat_oleh_id');
    }

    /**
     * Hari libur yang mencakup tanggal tertentu.
     *
     * @param  Builder<HariLibur>  $query
     * @return Builder<HariLibur>
     */
    public function scopeMencakup(Builder $query, CarbonInterface $tanggal): Builder
    {
        $hari = $tanggal->toDateString();

        return $query->whereDate('tanggal_mulai', '<=', $hari)->whereDate('tanggal_selesai', '>=', $hari);
    }

    /**
     * Banyak hari dalam rentang, termasuk hari pertama dan terakhir.
     */
    public function jumlahHari(): int
    {
        return (int) $this->tanggal_mulai->diffInDays($this->tanggal_selesai) + 1;
    }
}
