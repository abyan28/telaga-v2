<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\MetodePembayaran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Models\Concerns\PunyaSlugAcak;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu pembayaran (alur 6, db pembayaran), dibagi ke satu atau beberapa tagihan lewat `pembayaran_tagihan`.
 * Pembayaran Sah tidak pernah diubah atau dihapus. Koreksinya memakai pembatalan.
 *
 * @property int $id
 * @property string|null $nomor_kuitansi
 * @property CaraPembayaran $cara
 * @property MetodePembayaran $metode
 * @property int $jumlah
 * @property Carbon $tanggal_bayar
 * @property string|null $bank_asal
 * @property string|null $bukti
 * @property int|null $akun_kas_id
 * @property int|null $akun_id
 * @property int $dicatat_oleh_id
 * @property StatusPembayaran $status
 * @property int|null $diverifikasi_oleh_id
 * @property Carbon|null $sah_pada
 * @property string|null $alasan_tolak
 * @property Carbon|null $ditolak_pada
 * @property string|null $keterangan
 * @property string|null $alasan_batal
 * @property int|null $dibatalkan_oleh_id
 * @property Carbon|null $dibatalkan_pada
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, PembayaranTagihan> $pembagian
 * @property-read Collection<int, Tagihan> $tagihan
 * @property string $slug
 */
#[Table('pembayaran')]
#[Fillable(['nomor_kuitansi', 'cara', 'metode', 'jumlah', 'tanggal_bayar', 'bank_asal', 'bukti', 'akun_kas_id', 'akun_id', 'dicatat_oleh_id', 'status', 'diverifikasi_oleh_id', 'sah_pada', 'alasan_tolak', 'ditolak_pada', 'keterangan', 'alasan_batal', 'dibatalkan_oleh_id', 'dibatalkan_pada'])]
class Pembayaran extends Model
{
    use PunyaSlugAcak;

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'cara' => CaraPembayaran::class,
            'metode' => MetodePembayaran::class,
            'jumlah' => 'integer',
            'tanggal_bayar' => 'date',
            'status' => StatusPembayaran::class,
            'sah_pada' => 'datetime',
            'ditolak_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /**
     * Pembagian pembayaran ke setiap tagihan.
     *
     * @return HasMany<PembayaranTagihan, $this>
     */
    public function pembagian(): HasMany
    {
        return $this->hasMany(PembayaranTagihan::class, 'pembayaran_id');
    }

    /**
     * Tagihan yang dibayar, dengan jumlah bagiannya di `pivot->jumlah`.
     *
     * @return BelongsToMany<Tagihan, $this>
     */
    public function tagihan(): BelongsToMany
    {
        return $this->belongsToMany(Tagihan::class, 'pembayaran_tagihan', 'pembayaran_id', 'tagihan_id')->withPivot('jumlah');
    }

    /**
     * Akun kas tempat uang masuk. Kosong untuk pembayaran sebelum tanggal mulai.
     *
     * @return BelongsTo<AkunKas, $this>
     */
    public function akunKas(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'akun_kas_id');
    }

    /**
     * Akun wali yang mengunggah bukti.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function wali(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Akun pembuat catatan.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dicatat_oleh_id');
    }

    /**
     * Akun yang menandai Sah atau Ditolak.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diverifikasi_oleh_id');
    }

    /**
     * Akun yang membatalkan.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dibatalkan_oleh_id');
    }

    /**
     * Murid yang tagihannya dibayar, tanpa ganda, urut nama. Biaya pendaftaran anak yang belum diterima tidak punya
     * murid, sehingga tidak ikut (spec 4.3).
     *
     * @return \Illuminate\Support\Collection<int, Murid>
     */
    public function murid(): \Illuminate\Support\Collection
    {
        $this->loadMissing('tagihan.murid');

        return $this->tagihan->map(fn (Tagihan $tagihan): ?Murid => $tagihan->murid)
            ->filter()
            ->unique('id')
            ->sortBy('nama_lengkap')
            ->values();
    }

    /**
     * Nama anak yang dibayar, dipisah koma, termasuk anak pendaftar yang belum menjadi murid.
     */
    public function namaMurid(): string
    {
        $this->loadMissing(['tagihan.murid', 'tagihan.pendaftaran']);

        return $this->tagihan->map(fn (Tagihan $tagihan): string => $tagihan->namaAnak())->unique()->sort()->implode(', ');
    }
}
