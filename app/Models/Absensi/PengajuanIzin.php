<?php

namespace App\Models\Absensi;

use App\Enums\Absensi\JenisPengajuanIzin;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Models\Concerns\PunyaSlugAcak;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Pengajuan izin atau sakit seorang anak dari walinya untuk satu rentang tanggal (alur 8, db pengajuan_izin).
 *
 * @property int $id
 * @property int $murid_id
 * @property int $akun_id
 * @property int $kelas_id
 * @property JenisPengajuanIzin $jenis
 * @property Carbon $tanggal_mulai
 * @property Carbon $tanggal_selesai
 * @property string $keterangan
 * @property string|null $lampiran
 * @property StatusPengajuanIzin $status
 * @property int|null $diproses_oleh_id
 * @property Carbon|null $diproses_pada
 * @property string|null $alasan_tolak
 * @property Carbon|null $dibatalkan_pada
 * @property string $slug
 */
#[Table('pengajuan_izin')]
#[Fillable(['murid_id', 'akun_id', 'kelas_id', 'jenis', 'tanggal_mulai', 'tanggal_selesai', 'keterangan', 'lampiran', 'status', 'diproses_oleh_id', 'diproses_pada', 'alasan_tolak', 'dibatalkan_pada'])]
class PengajuanIzin extends Model
{
    use PunyaSlugAcak;

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisPengajuanIzin::class,
            'status' => StatusPengajuanIzin::class,
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diproses_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /**
     * Anak yang diajukan.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Wali yang mengajukan.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Kelas anak saat pengajuan dikirim. Menentukan wali kelas yang memproses.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Wali kelas atau Operator yang memproses.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diproses_oleh_id');
    }

    /**
     * Catatan absensi yang diisi dari pengajuan ini.
     *
     * @return HasMany<AbsensiMurid, $this>
     */
    public function absensi(): HasMany
    {
        return $this->hasMany(AbsensiMurid::class, 'pengajuan_izin_id');
    }

    /**
     * Pengajuan yang masih menunggu diproses.
     *
     * @param  Builder<PengajuanIzin>  $query
     * @return Builder<PengajuanIzin>
     */
    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where('status', StatusPengajuanIzin::Diajukan);
    }

    /**
     * Pengajuan yang menghitung tumpang tindih tanggal: Diajukan atau Diterima.
     *
     * @param  Builder<PengajuanIzin>  $query
     * @return Builder<PengajuanIzin>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', [StatusPengajuanIzin::Diajukan, StatusPengajuanIzin::Diterima]);
    }
}
