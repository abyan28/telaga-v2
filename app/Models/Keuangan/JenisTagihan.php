<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\SifatTagihan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Jenis tagihan (alur 6, db jenis_tagihan), misalnya SPP, Uang pangkal, atau biaya lain buatan Bendahara.
 * Jenis bawaan punya kode yang dipakai alur otomatis. Jenis tidak dihapus jika sudah dipakai, cukup dinonaktifkan.
 *
 * @property int $id
 * @property KodeJenisTagihan|null $kode
 * @property string $nama
 * @property SifatTagihan $sifat
 * @property int|null $nominal_bawaan
 * @property bool $boleh_dicicil
 * @property bool $aktif
 */
#[Table('jenis_tagihan')]
#[Fillable(['kode', 'nama', 'sifat', 'nominal_bawaan', 'boleh_dicicil', 'aktif'])]
class JenisTagihan extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'kode' => KodeJenisTagihan::class,
            'sifat' => SifatTagihan::class,
            'nominal_bawaan' => 'integer',
            'boleh_dicicil' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Semua tagihan berjenis ini.
     *
     * @return HasMany<Tagihan, $this>
     */
    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'jenis_tagihan_id');
    }

    /**
     * Semua penagihan massal berjenis ini.
     *
     * @return HasMany<Penagihan, $this>
     */
    public function penagihan(): HasMany
    {
        return $this->hasMany(Penagihan::class, 'jenis_tagihan_id');
    }

    /**
     * Kategori kas uang masuk otomatis jenis ini (spec 3.5).
     *
     * @return HasOne<KategoriKas, $this>
     */
    public function kategoriKas(): HasOne
    {
        return $this->hasOne(KategoriKas::class, 'jenis_tagihan_id');
    }

    /**
     * Jenis bawaan berkode tertentu. Selalu ada setelah DataBawaanSeeder dijalankan.
     */
    public static function berkode(KodeJenisTagihan $kode): self
    {
        return self::query()->where('kode', $kode)->firstOrFail();
    }

    /**
     * Jenis bawaan (berkode) tidak dapat dihapus, dinonaktifkan, atau diubah sifat dan aturan cicilnya.
     */
    public function bawaan(): bool
    {
        return $this->kode !== null;
    }

    /**
     * Jenis yang boleh ditagih dari halaman tagihan: aktif dan bukan jenis yang tagihannya dibuat alur PPDB.
     *
     * @param  Builder<JenisTagihan>  $query
     * @return Builder<JenisTagihan>
     */
    public function scopeDapatDitagih(Builder $query): Builder
    {
        $ppdb = array_values(array_filter(KodeJenisTagihan::cases(), fn (KodeJenisTagihan $kode): bool => $kode->dariPpdb()));

        return $query->where('aktif', true)
            ->where(fn (Builder $q) => $q->whereNull('kode')->orWhereNotIn('kode', array_map(fn (KodeJenisTagihan $kode): string => $kode->value, $ppdb)));
    }

    /**
     * Apakah jenis ini boleh ditagih dari halaman tagihan (lihat scopeDapatDitagih).
     */
    public function dapatDitagih(): bool
    {
        return $this->aktif && ! ($this->kode?->dariPpdb() ?? false);
    }

    /**
     * Apakah jenis ini sudah pernah dipakai tagihan atau penagihan.
     */
    public function sudahDipakai(): bool
    {
        return $this->tagihan()->exists() || $this->penagihan()->exists();
    }
}
