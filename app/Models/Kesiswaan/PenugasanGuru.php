<?php

namespace App\Models\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Penugasan seorang guru di satu kelas, sebagai wali kelas atau guru pendamping (alur 4). Punya tanggal
 * mulai dan tanggal selesai (kosong berarti masih berlaku), sehingga pergantian guru tetap tercatat.
 *
 * @property int $id
 * @property int $kelas_id
 * @property int $akun_id
 * @property JenisPenugasan $jenis
 * @property bool $guru_qiraati Guru Qiraati kelas itu; wali kelas atau guru pendamping (alur 9, Rapor hafalan)
 * @property Carbon $tanggal_mulai
 * @property Carbon|null $tanggal_selesai
 */
#[Table('penugasan_guru')]
#[Fillable(['kelas_id', 'akun_id', 'jenis', 'guru_qiraati', 'tanggal_mulai', 'tanggal_selesai'])]
class PenugasanGuru extends Model
{
    /** @var array<string, mixed> Bawaan kolom, agar penugasan yang baru dibuat langsung punya nilainya. */
    protected $attributes = ['guru_qiraati' => false];

    /** Penugasan belum dimulai. */
    public const BELUM_MULAI = 'Belum mulai';

    /** Penugasan sedang berlaku. */
    public const BERLAKU = 'Berlaku';

    /** Penugasan sudah selesai. */
    public const SELESAI = 'Selesai';

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'guru_qiraati' => 'boolean',
            'jenis' => JenisPenugasan::class,
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    /**
     * Kelas tempat guru bertugas.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Akun guru yang ditugaskan.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Penugasan yang berlaku pada satu tanggal: sudah mulai, dan belum selesai atau selesai pada tanggal itu
     * atau sesudahnya. Tanggal mulai dan tanggal selesai sama-sama termasuk.
     *
     * @param  Builder<PenugasanGuru>  $query
     * @return Builder<PenugasanGuru>
     */
    public function scopeBerlakuPada(Builder $query, CarbonInterface $pada): Builder
    {
        return $query
            ->whereDate('tanggal_mulai', '<=', $pada->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', $pada->toDateString()));
    }

    /**
     * Keadaan penugasan pada satu tanggal (bawaan hari ini): Belum mulai, Berlaku, atau Selesai.
     */
    public function keadaan(?CarbonInterface $pada = null): string
    {
        $hari = ($pada ?? now())->copy()->startOfDay();

        if ($this->tanggal_mulai->gt($hari)) {
            return self::BELUM_MULAI;
        }

        return $this->tanggal_selesai !== null && $this->tanggal_selesai->lt($hari)
            ? self::SELESAI
            : self::BERLAKU;
    }
}
