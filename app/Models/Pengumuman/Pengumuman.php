<?php

namespace App\Models\Pengumuman;

use App\Enums\Pengumuman\SasaranPengumuman;
use App\Enums\Pengumuman\StatusPengumuman;
use App\Models\Concerns\PunyaSlugAcak;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Pengumuman dari sekolah ke wali (alur 8, db pengumuman). Komunikasi satu arah.
 *
 * @property int $id
 * @property string $judul
 * @property string $isi
 * @property SasaranPengumuman $sasaran
 * @property list<int>|null $sasaran_rincian
 * @property bool $kirim_email
 * @property StatusPengumuman $status
 * @property int $dibuat_oleh_id
 * @property Carbon|null $terbit_pada
 * @property Carbon|null $diperbarui_pada
 * @property int|null $ditarik_oleh_id
 * @property Carbon|null $ditarik_pada
 * @property-read int|null $sudah_dibaca_count Hitungan opsional dari withCount pada daftar staf.
 * @property string $slug
 */
#[Table('pengumuman')]
#[Fillable(['judul', 'isi', 'sasaran', 'sasaran_rincian', 'kirim_email', 'status', 'dibuat_oleh_id', 'terbit_pada', 'diperbarui_pada', 'ditarik_oleh_id', 'ditarik_pada'])]
class Pengumuman extends Model
{
    use PunyaSlugAcak;

    /** Jumlah lampiran terbanyak per pengumuman (arsi 5). */
    public const MAKS_LAMPIRAN = 5;

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sasaran' => SasaranPengumuman::class,
            'status' => StatusPengumuman::class,
            'sasaran_rincian' => 'array',
            'kirim_email' => 'boolean',
            'terbit_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
            'ditarik_pada' => 'datetime',
        ];
    }

    /**
     * Pembuat pengumuman.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dibuat_oleh_id');
    }

    /**
     * Akun yang menarik pengumuman.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function penarik(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'ditarik_oleh_id');
    }

    /**
     * Lampiran, urut menurut urutannya.
     *
     * @return HasMany<LampiranPengumuman, $this>
     */
    public function lampiran(): HasMany
    {
        return $this->hasMany(LampiranPengumuman::class, 'pengumuman_id')->orderBy('urutan');
    }

    /**
     * Penerima yang ditetapkan saat terbit, beserta waktu bacanya.
     *
     * @return BelongsToMany<Akun, $this>
     */
    public function penerima(): BelongsToMany
    {
        return $this->belongsToMany(Akun::class, 'penerima_pengumuman', 'pengumuman_id', 'akun_id')->withPivot('dibaca_pada');
    }

    /**
     * Pengumuman yang sedang tampil di beranda wali.
     *
     * @param  Builder<Pengumuman>  $query
     * @return Builder<Pengumuman>
     */
    public function scopeTerbit(Builder $query): Builder
    {
        return $query->where('status', StatusPengumuman::Terbit);
    }
}
