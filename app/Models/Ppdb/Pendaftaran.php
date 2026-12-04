<?php

namespace App\Models\Ppdb;

use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Pendaftaran satu anak (alur 5; db pendaftaran), termasuk pindahan dan peralihan. Kolom inti untuk pencarian dan
 * syarat usia, sisanya di `data_formulir` dengan kunci yang sama dengan kolom `murid`.
 *
 * @property int $id
 * @property string|null $nomor
 * @property int $periode_ppdb_id
 * @property int $akun_id
 * @property int $diisi_oleh_id
 * @property JenisPendaftaran $jenis
 * @property int $tingkat_id
 * @property StatusPendaftaran $status
 * @property string $nama_lengkap
 * @property string|null $nik
 * @property string|null $jenis_kelamin
 * @property Carbon|null $tanggal_lahir
 * @property array<string, mixed>|null $data_formulir
 * @property Carbon|null $dikirim_pada
 * @property int|null $murid_id
 * @property Carbon|null $dikecualikan_pada
 * @property int|null $dikecualikan_oleh_id
 * @property string|null $alasan_pengecualian
 * @property int|null $persen_potongan
 * @property int|null $nominal_potongan
 * @property-read PeriodePpdb $periode
 */
#[Table('pendaftaran')]
#[Fillable([
    'nomor', 'periode_ppdb_id', 'akun_id', 'diisi_oleh_id', 'jenis', 'tingkat_id', 'status', 'nama_lengkap', 'nik',
    'jenis_kelamin', 'tanggal_lahir', 'data_formulir', 'dikirim_pada', 'murid_id', 'dikecualikan_pada',
    'dikecualikan_oleh_id', 'alasan_pengecualian', 'persen_potongan', 'nominal_potongan',
])]
class Pendaftaran extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisPendaftaran::class,
            'status' => StatusPendaftaran::class,
            'tanggal_lahir' => 'date',
            'data_formulir' => 'array',
            'dikirim_pada' => 'datetime',
            'dikecualikan_pada' => 'datetime',
            'persen_potongan' => 'integer',
            'nominal_potongan' => 'integer',
        ];
    }

    /**
     * Periode tempat pendaftaran ini.
     *
     * @return BelongsTo<PeriodePpdb, $this>
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodePpdb::class, 'periode_ppdb_id');
    }

    /**
     * Akun pendaftar (calon wali).
     *
     * @return BelongsTo<Akun, $this>
     */
    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Akun yang membuat pendaftaran: pendaftar sendiri atau Operator.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function diisiOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diisi_oleh_id');
    }

    /**
     * Tingkat tujuan.
     *
     * @return BelongsTo<Tingkat, $this>
     */
    public function tingkat(): BelongsTo
    {
        return $this->belongsTo(Tingkat::class, 'tingkat_id');
    }

    /**
     * Data murid hasil penerimaan.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Dokumen yang dilampirkan.
     *
     * @return HasMany<DokumenPendaftaran, $this>
     */
    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenPendaftaran::class, 'pendaftaran_id');
    }

    /**
     * Riwayat perubahan status, terlama di atas.
     *
     * @return HasMany<RiwayatPendaftaran, $this>
     */
    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatPendaftaran::class, 'pendaftaran_id')->orderBy('id');
    }

    /**
     * Tagihan biaya pendaftaran dan biaya penerimaan pendaftaran ini.
     *
     * @return HasMany<Tagihan, $this>
     */
    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'pendaftaran_id');
    }

    /**
     * Pendaftaran yang menahan kursi (alur 5, Kuota dan daftar tunggu; db pendaftaran): Dikirim, Perlu perbaikan,
     * atau Diterima, ditambah pendaftaran peralihan yang masih Draf.
     *
     * @param  Builder<Pendaftaran>  $query
     * @return Builder<Pendaftaran>
     */
    public function scopeMenahanKursi(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->whereIn('status', StatusPendaftaran::menahanKursi())
            ->orWhere(fn (Builder $peralihan) => $peralihan
                ->where('jenis', JenisPendaftaran::Peralihan)
                ->where('status', StatusPendaftaran::Draf)));
    }
}
