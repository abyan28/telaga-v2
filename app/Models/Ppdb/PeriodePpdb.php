<?php

namespace App\Models\Ppdb;

use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Models\Kesiswaan\TahunAjaran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Periode PPDB untuk satu tahun ajaran tujuan (alur 5, Periode PPDB; db periode_ppdb). Memuat kuota, dokumen wajib,
 * dan jatuh tempo biaya penerimaan. Aturan perubahannya ada di App\Actions\Ppdb.
 *
 * @property int $id
 * @property int $tahun_ajaran_id
 * @property StatusPeriodePpdb $status
 * @property Carbon|null $tanggal_buka
 * @property Carbon|null $tanggal_tutup
 * @property int $kuota
 * @property Carbon $jatuh_tempo_uang_pangkal
 * @property-read TahunAjaran $tahunAjaran
 */
#[Table('periode_ppdb')]
#[Fillable(['tahun_ajaran_id', 'status', 'tanggal_buka', 'tanggal_tutup', 'kuota', 'jatuh_tempo_uang_pangkal'])]
class PeriodePpdb extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusPeriodePpdb::class,
            'tanggal_buka' => 'date',
            'tanggal_tutup' => 'date',
            'kuota' => 'integer',
            'jatuh_tempo_uang_pangkal' => 'date',
        ];
    }

    /**
     * Tahun ajaran tujuan periode ini.
     *
     * @return BelongsTo<TahunAjaran, $this>
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Dokumen wajib periode ini (tabel periode_dokumen).
     *
     * @return BelongsToMany<JenisDokumen, $this>
     */
    public function dokumenWajib(): BelongsToMany
    {
        return $this->belongsToMany(JenisDokumen::class, 'periode_dokumen', 'periode_ppdb_id', 'jenis_dokumen_id')
            ->orderBy('jenis_dokumen.id');
    }

    /**
     * Semua pendaftaran pada periode ini, termasuk pindahan dan peralihan.
     *
     * @return HasMany<Pendaftaran, $this>
     */
    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'periode_ppdb_id');
    }

    /**
     * Periode yang sedang Dibuka, atau null. Hanya satu periode yang boleh Dibuka (alur 5).
     */
    public static function dibuka(): ?self
    {
        return self::query()->where('status', StatusPeriodePpdb::Dibuka)->first();
    }

    /**
     * Periode yang Dibuka dan tanggal tutupnya sudah lewat, untuk ditutup otomatis.
     *
     * @param  Builder<PeriodePpdb>  $query
     * @return Builder<PeriodePpdb>
     */
    public function scopeLewatTanggalTutup(Builder $query): Builder
    {
        return $query->where('status', StatusPeriodePpdb::Dibuka)
            ->whereNotNull('tanggal_tutup')
            ->where('tanggal_tutup', '<', today()->toDateString());
    }

    /**
     * Kursi terisi (alur 5, Kuota dan daftar tunggu): pendaftaran yang sudah ditagih biaya pendaftaran dan belum
     * diputuskan, yang Diterima, dan pendaftaran peralihan yang masih Draf.
     */
    public function kursiTerisi(): int
    {
        return $this->pendaftaran()->menahanKursi()->count();
    }

    /**
     * Sisa kursi, tidak pernah kurang dari nol.
     */
    public function sisaKursi(): int
    {
        return max(0, $this->kuota - $this->kursiTerisi());
    }

    /**
     * Kuota penuh jika kursi terisi sudah sama dengan kuota.
     */
    public function kuotaPenuh(): bool
    {
        return $this->sisaKursi() === 0;
    }

    /**
     * Dokumen wajib terkunci setelah ada formulir yang dikirim pada periode ini (keputusan 4 spec 4.1).
     */
    public function dokumenTerkunci(): bool
    {
        return $this->pendaftaran()->whereNotNull('dikirim_pada')->exists();
    }

    /**
     * Nama yang tampil di halaman, misalnya "PPDB 2027/2028".
     */
    public function nama(): string
    {
        return 'PPDB '.$this->tahunAjaran->nama;
    }
}
