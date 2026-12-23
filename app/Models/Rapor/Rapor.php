<?php

namespace App\Models\Rapor;

use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Models\Concerns\PunyaSlugAcak;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Semester;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu versi rapor satu murid pada satu semester (alur 9, db rapor). Task 7.3 mengisi draf; pengajuan, penerbitan, dan
 * revisi ada di Task 7.4 (AjukanRapor, SetujuiRapor, KembalikanRapor, BukaRevisiRapor).
 *
 * @property int $id
 * @property int $murid_id
 * @property int $semester_id
 * @property int $kelas_id
 * @property JenisRapor $jenis
 * @property int $versi
 * @property StatusRapor $status
 * @property string|null $capaian_kokurikuler
 * @property string|null $refleksi_guru
 * @property string|null $qiraati
 * @property string|null $catatan_hafalan
 * @property int|null $diajukan_oleh_id
 * @property Carbon|null $diajukan_pada
 * @property string|null $catatan_pengembalian
 * @property int|null $disetujui_oleh_id
 * @property Carbon|null $terbit_pada
 * @property string|null $alasan_revisi
 * @property int|null $dibuka_oleh_id
 * @property array<string, mixed>|null $isi_terbit
 * @property Carbon|null $email_dikirim_pada
 * @property string $slug
 */
#[Table('rapor')]
#[Fillable(['murid_id', 'semester_id', 'kelas_id', 'jenis', 'qiraati', 'catatan_hafalan', 'versi', 'status', 'capaian_kokurikuler', 'refleksi_guru', 'diajukan_oleh_id', 'diajukan_pada', 'catatan_pengembalian', 'disetujui_oleh_id', 'terbit_pada', 'alasan_revisi', 'dibuka_oleh_id', 'isi_terbit', 'email_dikirim_pada'])]
class Rapor extends Model
{
    use PunyaSlugAcak;

    /** @var array<string, mixed> Bawaan kolom, agar rapor yang baru dibuat langsung punya jenis. */
    protected $attributes = ['jenis' => 'utama'];

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisRapor::class,
            'status' => StatusRapor::class,
            'diajukan_pada' => 'datetime',
            'terbit_pada' => 'datetime',
            'email_dikirim_pada' => 'datetime',
            'isi_terbit' => 'array',
        ];
    }

    /**
     * Murid pemilik rapor.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Semester rapor.
     *
     * @return BelongsTo<Semester, $this>
     */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    /**
     * Kelas tempat murid berada pada tanggal akhir hitung.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Tingkat ketercapaian yang sudah diisi per butir.
     *
     * @return HasMany<RaporCapaian, $this>
     */
    public function capaian(): HasMany
    {
        return $this->hasMany(RaporCapaian::class, 'rapor_id');
    }

    /**
     * Predikat dan deskripsi Panca Cinta yang sudah diisi per aspek.
     *
     * @return HasMany<RaporPancaCinta, $this>
     */
    public function pancaCinta(): HasMany
    {
        return $this->hasMany(RaporPancaCinta::class, 'rapor_id');
    }

    /**
     * Capaian dan foto lampiran per dimensi.
     *
     * @return HasMany<RaporLampiran, $this>
     */
    public function lampiran(): HasMany
    {
        return $this->hasMany(RaporLampiran::class, 'rapor_id');
    }

    /**
     * Penilaian butir hafalan (rapor hafalan).
     *
     * @return HasMany<RaporHafalanNilai, $this>
     */
    public function nilaiHafalan(): HasMany
    {
        return $this->hasMany(RaporHafalanNilai::class, 'rapor_id');
    }

    /**
     * Hanya rapor satu jenis: utama atau hafalan.
     *
     * @param  Builder<Rapor>  $query
     * @return Builder<Rapor>
     */
    public function scopeJenis(Builder $query, JenisRapor $jenis): Builder
    {
        return $query->where('rapor.jenis', $jenis->value);
    }

    /**
     * Hanya versi terbaru setiap rapor murid per semester.
     *
     * @param  Builder<Rapor>  $query
     * @return Builder<Rapor>
     */
    public function scopeVersiTerbaru(Builder $query): Builder
    {
        return $query->whereRaw('rapor.versi = (SELECT MAX(r2.versi) FROM rapor r2 WHERE r2.murid_id = rapor.murid_id AND r2.semester_id = rapor.semester_id AND r2.jenis = rapor.jenis)');
    }

    /**
     * Rapor yang boleh dilihat wali (alur 9, Yang dilihat wali): versi Terbit terbesar setiap murid dan semester, mulai
     * tanggal pembagian rapor semester itu. Selama revisi berjalan, versi Terbit sebelumnya yang terpakai.
     *
     * @param  Builder<Rapor>  $query
     * @return Builder<Rapor>
     */
    public function scopeDilihatWali(Builder $query): Builder
    {
        $terbit = StatusRapor::Terbit->value;

        return $query->where('rapor.status', $terbit)
            ->whereRaw('rapor.versi = (SELECT MAX(r2.versi) FROM rapor r2 WHERE r2.murid_id = rapor.murid_id AND r2.semester_id = rapor.semester_id AND r2.jenis = rapor.jenis AND r2.status = ?)', [$terbit])
            ->whereHas('semester', fn (Builder $semester) => $semester->whereDate('tanggal_pembagian_rapor', '<=', today()->toDateString()));
    }

    /**
     * Apakah ini versi terbaru rapor murid itu pada semester itu.
     */
    public function versiTerbaru(): bool
    {
        return ! self::query()->jenis($this->jenis)->where('murid_id', $this->murid_id)->where('semester_id', $this->semester_id)->where('versi', '>', $this->versi)->exists();
    }

    /**
     * Apakah isiannya masih boleh diubah guru (Draf atau Dikembalikan).
     */
    public function dapatDiubah(): bool
    {
        return $this->status->dapatDiubah();
    }
}
