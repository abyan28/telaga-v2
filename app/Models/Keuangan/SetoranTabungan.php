<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\CaraSetoran;
use App\Enums\Keuangan\StatusSetoran;
use App\Models\Kesiswaan\Kelas;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu catatan setoran tabungan (alur 7, Setoran tabungan; db setoran_tabungan): lewat wali kelas untuk banyak anak,
 * atau langsung oleh Bendahara.
 *
 * @property int $id
 * @property CaraSetoran $cara
 * @property int|null $kelas_id
 * @property Carbon $tanggal
 * @property StatusSetoran $status
 * @property int $dicatat_oleh_id
 * @property int|null $akun_kas_id
 * @property Carbon|null $tanggal_diposting
 * @property int|null $diposting_oleh_id
 * @property string|null $alasan_batal
 * @property int|null $dibatalkan_oleh_id
 * @property Carbon|null $dibatalkan_pada
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('setoran_tabungan')]
#[Fillable(['cara', 'kelas_id', 'tanggal', 'status', 'dicatat_oleh_id', 'akun_kas_id', 'tanggal_diposting', 'diposting_oleh_id', 'alasan_batal', 'dibatalkan_oleh_id', 'dibatalkan_pada'])]
class SetoranTabungan extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'cara' => CaraSetoran::class,
            'status' => StatusSetoran::class,
            'tanggal' => 'date',
            'tanggal_diposting' => 'date',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /**
     * Nominal setiap anak.
     *
     * @return HasMany<SetoranTabunganRincian, $this>
     */
    public function rincian(): HasMany
    {
        return $this->hasMany(SetoranTabunganRincian::class, 'setoran_tabungan_id');
    }

    /**
     * Kelas tempat setoran dicatat (lewat wali kelas).
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Akun kas tempat uang disimpan setelah diposting.
     *
     * @return BelongsTo<AkunKas, $this>
     */
    public function akunKas(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'akun_kas_id');
    }

    /**
     * Pencatat setoran.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dicatat_oleh_id');
    }

    /**
     * Pemosting setoran.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function dipostingOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diposting_oleh_id');
    }

    /**
     * Setoran yang boleh dilihat akun (alur 1, Batas data): semua setoran untuk pemegang izin tabungan semua murid,
     * selain itu setoran kelas yang sedang diampu sebagai wali kelas dan setoran yang dicatatnya sendiri.
     *
     * @param  Builder<SetoranTabungan>  $query
     * @return Builder<SetoranTabungan>
     */
    public function scopeDapatDilihatOleh(Builder $query, Akun $akun): Builder
    {
        foreach (['tabungan.lihat', 'tabungan.posting', 'tabungan.transaksi', 'tabungan.batal'] as $izin) {
            if ($akun->can($izin)) {
                return $query;
            }
        }

        if (! $akun->can('tabungan.lihat_kelas') && ! $akun->can('tabungan.setor_kelas')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn (Builder $batas) => $batas
            ->where('dicatat_oleh_id', $akun->id)
            ->orWhereIn('kelas_id', Kelas::query()->diampuOleh($akun, hanyaWaliKelas: true)->select('kelas.id')));
    }

    /**
     * Judul singkat untuk jendela dan log, misalnya "setoran kelas A1 03/12/2026".
     */
    public function label(): string
    {
        $tempat = $this->cara === CaraSetoran::LewatWaliKelas ? 'kelas '.($this->kelas->nama ?? '-') : 'langsung';

        return "setoran {$tempat} {$this->tanggal->format('d/m/Y')}";
    }
}
