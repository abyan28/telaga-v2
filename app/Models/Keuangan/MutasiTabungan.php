<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Models\Concerns\RapikanHurufKapital;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Satu baris buku besar tabungan (db mutasi_tabungan). Baris hanya ditambah lewat
 * `App\Support\Keuangan\BukuTabungan`, tidak pernah diubah atau dihapus. Pembatalan menambah baris pembalik.
 *
 * @property int $id
 * @property int $tabungan_id
 * @property Carbon $tanggal
 * @property JenisMutasiTabungan $jenis
 * @property int $nominal
 * @property int|null $setoran_tabungan_rincian_id
 * @property int|null $pembayaran_id
 * @property int|null $akun_kas_id
 * @property string|null $penerima
 * @property bool $pembagian_akhir_tahun
 * @property string|null $keterangan
 * @property int|null $membatalkan_id
 * @property int $dicatat_oleh_id
 * @property Carbon $created_at
 */
#[Table('mutasi_tabungan')]
#[Fillable(['tabungan_id', 'tanggal', 'jenis', 'nominal', 'setoran_tabungan_rincian_id', 'pembayaran_id', 'akun_kas_id', 'penerima', 'pembagian_akhir_tahun', 'keterangan', 'membatalkan_id', 'dicatat_oleh_id'])]
class MutasiTabungan extends Model
{
    use RapikanHurufKapital;

    public const UPDATED_AT = null;

    /**
     * Baris buku besar tidak dapat diubah atau dihapus (db, Kas dan tabungan).
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Baris buku besar tabungan tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Baris buku besar tabungan tidak dapat dihapus.'));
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
            'jenis' => JenisMutasiTabungan::class,
            'nominal' => 'integer',
            'pembagian_akhir_tahun' => 'boolean',
        ];
    }

    /**
     * Rekening tabungan baris ini.
     *
     * @return BelongsTo<Tabungan, $this>
     */
    public function tabungan(): BelongsTo
    {
        return $this->belongsTo(Tabungan::class, 'tabungan_id');
    }

    /**
     * Pembayaran tagihan dari tabungan (jenis bayar_tagihan).
     *
     * @return BelongsTo<Pembayaran, $this>
     */
    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'pembayaran_id');
    }

    /**
     * Rincian setoran asal (jenis setoran).
     *
     * @return BelongsTo<SetoranTabunganRincian, $this>
     */
    public function rincianSetoran(): BelongsTo
    {
        return $this->belongsTo(SetoranTabunganRincian::class, 'setoran_tabungan_rincian_id');
    }

    /**
     * Akun kas sumber uang penarikan.
     *
     * @return BelongsTo<AkunKas, $this>
     */
    public function akunKas(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'akun_kas_id');
    }

    /**
     * Baris pembalik yang membatalkan baris ini.
     *
     * @return HasOne<MutasiTabungan, $this>
     */
    public function pembalik(): HasOne
    {
        return $this->hasOne(MutasiTabungan::class, 'membatalkan_id');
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
     * Baris ini membatalkan baris lain.
     */
    public function adalahPembalik(): bool
    {
        return $this->membatalkan_id !== null;
    }

    /**
     * Pengaruh baris pada saldo, bertanda: positif menambah, negatif mengurangi.
     */
    public function perubahan(): int
    {
        return $this->nominal * $this->jenis->tanda() * ($this->adalahPembalik() ? -1 : 1);
    }

    /**
     * Nama penerima uang.
     *
     * @return list<string>
     */
    protected function kolomHurufKapital(): array
    {
        return ['penerima'];
    }
}
