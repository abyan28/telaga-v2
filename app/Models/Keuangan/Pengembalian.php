<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\StatusPengembalian;
use App\Models\Concerns\RapikanHurufKapital;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Uang yang dikembalikan ke wali dari satu tagihan (alur 6, Koreksi dan pengembalian; db pengembalian).
 * Pengembalian Sah mengurangi `terbayar` tagihan asalnya. Tidak dihapus, hanya dibatalkan.
 *
 * @property int $id
 * @property int $tagihan_id
 * @property int $jumlah
 * @property Carbon $tanggal
 * @property int $akun_kas_id
 * @property string $penerima
 * @property string $alasan
 * @property bool $kelebihan_pengunduran
 * @property StatusPengembalian $status
 * @property int $dicatat_oleh_id
 * @property string|null $alasan_batal
 * @property int|null $dibatalkan_oleh_id
 * @property Carbon|null $dibatalkan_pada
 * @property Carbon $created_at
 */
#[Table('pengembalian')]
#[Fillable(['tagihan_id', 'jumlah', 'tanggal', 'akun_kas_id', 'penerima', 'alasan', 'kelebihan_pengunduran', 'status', 'dicatat_oleh_id', 'alasan_batal', 'dibatalkan_oleh_id', 'dibatalkan_pada'])]
class Pengembalian extends Model
{
    use RapikanHurufKapital;

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'tanggal' => 'date',
            'kelebihan_pengunduran' => 'boolean',
            'status' => StatusPengembalian::class,
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /**
     * Tagihan asal uang.
     *
     * @return BelongsTo<Tagihan, $this>
     */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }

    /**
     * Akun kas sumber uang keluar.
     *
     * @return BelongsTo<AkunKas, $this>
     */
    public function akunKas(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'akun_kas_id');
    }

    /**
     * Akun pencatat.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dicatat_oleh_id');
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
