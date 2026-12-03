<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\JenisTransaksiKas;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Satu baris buku besar kas (alur 7, Pencatatan kas; db transaksi_kas). Baris hanya ditambah lewat
 * `App\Support\Keuangan\BukuKas`, tidak pernah diubah atau dihapus. Pembatalan berarti menambah baris pembalik yang
 * merujuk baris asal lewat `membatalkan_id`.
 *
 * @property int $id
 * @property Carbon $tanggal
 * @property int $akun_kas_id
 * @property JenisTransaksiKas $jenis
 * @property int|null $akun_kas_tujuan_id
 * @property int|null $kategori_kas_id
 * @property int $nominal
 * @property string|null $keterangan
 * @property string|null $nota
 * @property int|null $pembayaran_id
 * @property int|null $pengembalian_id
 * @property int|null $setoran_tabungan_id
 * @property int|null $mutasi_tabungan_id
 * @property int|null $membatalkan_id
 * @property int $dicatat_oleh_id
 * @property Carbon $created_at
 */
#[Table('transaksi_kas')]
#[Fillable(['tanggal', 'akun_kas_id', 'jenis', 'akun_kas_tujuan_id', 'kategori_kas_id', 'nominal', 'keterangan', 'nota', 'pembayaran_id', 'pengembalian_id', 'setoran_tabungan_id', 'mutasi_tabungan_id', 'membatalkan_id', 'dicatat_oleh_id'])]
class TransaksiKas extends Model
{
    public const UPDATED_AT = null;

    /**
     * Baris buku besar tidak dapat diubah atau dihapus (db, Kas dan tabungan).
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Baris buku besar kas tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Baris buku besar kas tidak dapat dihapus.'));
    }

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jenis' => JenisTransaksiKas::class,
            'nominal' => 'integer',
        ];
    }

    /**
     * Akun kas utama (akun asal untuk pindah dana).
     *
     * @return BelongsTo<AkunKas, $this>
     */
    public function akunKas(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'akun_kas_id');
    }

    /**
     * Akun tujuan pindah dana.
     *
     * @return BelongsTo<AkunKas, $this>
     */
    public function akunKasTujuan(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'akun_kas_tujuan_id');
    }

    /**
     * Kategori uang masuk atau keluar.
     *
     * @return BelongsTo<KategoriKas, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriKas::class, 'kategori_kas_id');
    }

    /**
     * Pembayaran wali sumber baris ini.
     *
     * @return BelongsTo<Pembayaran, $this>
     */
    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'pembayaran_id');
    }

    /**
     * Pengembalian sumber baris ini.
     *
     * @return BelongsTo<Pengembalian, $this>
     */
    public function pengembalian(): BelongsTo
    {
        return $this->belongsTo(Pengembalian::class, 'pengembalian_id');
    }

    /**
     * Baris asal yang dibatalkan baris ini (hanya untuk baris pembalik).
     *
     * @return BelongsTo<TransaksiKas, $this>
     */
    public function asal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'membatalkan_id');
    }

    /**
     * Baris pembalik yang membatalkan baris ini.
     *
     * @return HasOne<TransaksiKas, $this>
     */
    public function pembalik(): HasOne
    {
        return $this->hasOne(self::class, 'membatalkan_id');
    }

    /**
     * Pencatat baris.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dicatat_oleh_id');
    }

    /**
     * Apakah baris ini baris pembalik.
     */
    public function adalahPembalik(): bool
    {
        return $this->membatalkan_id !== null;
    }

    /**
     * Apakah baris ini dibuat otomatis dari pembayaran, pengembalian, atau tabungan.
     */
    public function otomatis(): bool
    {
        return $this->pembayaran_id !== null || $this->pengembalian_id !== null
            || $this->setoran_tabungan_id !== null || $this->mutasi_tabungan_id !== null;
    }
}
