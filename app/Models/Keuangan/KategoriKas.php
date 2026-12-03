<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\ArahKategori;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kategori uang masuk atau keluar (alur 7, Kategori; db kategori_kas). Kategori otomatis, yaitu yang tertaut ke
 * jenis tagihan atau berkode, dibuat sistem dan tidak dapat dipilih untuk catatan manual, diubah, atau dihapus.
 *
 * @property int $id
 * @property string $nama
 * @property ArahKategori $arah
 * @property int|null $jenis_tagihan_id
 * @property string|null $kode
 * @property bool $aktif
 */
#[Table('kategori_kas')]
#[Fillable(['nama', 'arah', 'jenis_tagihan_id', 'kode', 'aktif'])]
class KategoriKas extends Model
{
    /** Kode kategori keluar otomatis untuk pengembalian uang (spec 3.5 Keputusan 1). */
    public const KODE_PENGEMBALIAN = 'pengembalian';

    /**
     * Nilai bawaan kolom yang tidak diisi saat dibuat.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'aktif' => true,
    ];

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'arah' => ArahKategori::class,
            'aktif' => 'boolean',
        ];
    }

    /**
     * Jenis tagihan pemilik kategori otomatis.
     *
     * @return BelongsTo<JenisTagihan, $this>
     */
    public function jenisTagihan(): BelongsTo
    {
        return $this->belongsTo(JenisTagihan::class, 'jenis_tagihan_id');
    }

    /**
     * Baris buku besar yang memakai kategori ini.
     *
     * @return HasMany<TransaksiKas, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiKas::class, 'kategori_kas_id');
    }

    /**
     * Apakah kategori ini dibuat sistem (tertaut ke jenis tagihan atau berkode).
     */
    public function otomatis(): bool
    {
        return $this->jenis_tagihan_id !== null || $this->kode !== null;
    }

    /**
     * Kategori yang boleh dipilih untuk catatan manual: aktif dan bukan otomatis.
     *
     * @param  Builder<KategoriKas>  $query
     * @return Builder<KategoriKas>
     */
    public function scopeManual(Builder $query): Builder
    {
        return $query->where('aktif', true)->whereNull('jenis_tagihan_id')->whereNull('kode');
    }

    /**
     * Kategori uang masuk otomatis untuk satu jenis tagihan. Dibuat jika belum ada, misalnya untuk jenis yang dibuat
     * sebelum Task 3.5.
     */
    public static function untukJenis(JenisTagihan $jenis): self
    {
        return self::query()->firstOrCreate(
            ['jenis_tagihan_id' => $jenis->id],
            ['nama' => $jenis->nama, 'arah' => ArahKategori::Masuk],
        );
    }

    /**
     * Kategori uang keluar otomatis "Pengembalian Uang". Dibuat jika belum ada.
     */
    public static function pengembalian(): self
    {
        return self::query()->firstOrCreate(
            ['kode' => self::KODE_PENGEMBALIAN],
            ['nama' => 'Pengembalian Uang', 'arah' => ArahKategori::Keluar],
        );
    }
}
