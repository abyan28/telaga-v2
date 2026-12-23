<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Concerns\PunyaSlugAcak;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Tagihan satu murid (alur 6, db tagihan). Tidak pernah dihapus, hanya dibatalkan. `terbayar` dan status
 * Belum dibayar, Sebagian, dan Lunas dihitung dari pembayaran dan pengembalian yang Sah (HitungUlangTagihan),
 * tidak diubah manual. Biaya pendaftaran PPDB belum punya murid sampai anaknya diterima (spec 4.3), sehingga
 * nama anak dan penerima kabar dibaca lewat `namaAnak()` dan `akunPenerimaKabar()`.
 *
 * @property int $id
 * @property int|null $murid_id
 * @property int $jenis_tagihan_id
 * @property int|null $penagihan_id
 * @property int|null $pendaftaran_id
 * @property string $nama
 * @property Carbon|null $bulan
 * @property int $nominal
 * @property int|null $nominal_penuh
 * @property int|null $keringanan_murid_id
 * @property int $potongan_keringanan
 * @property int $terbayar
 * @property Carbon $jatuh_tempo
 * @property StatusTagihan $status
 * @property bool $saldo_awal
 * @property string|null $keterangan
 * @property int|null $dibuat_oleh_id
 * @property Carbon|null $lunas_pada
 * @property string|null $alasan_batal
 * @property int|null $dibatalkan_oleh_id
 * @property Carbon|null $dibatalkan_pada
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property string $slug
 */
#[Table('tagihan')]
#[Fillable(['murid_id', 'jenis_tagihan_id', 'penagihan_id', 'pendaftaran_id', 'nama', 'bulan', 'nominal', 'nominal_penuh', 'keringanan_murid_id', 'potongan_keringanan', 'terbayar', 'jatuh_tempo', 'status', 'lunas_pada', 'saldo_awal', 'keterangan', 'dibuat_oleh_id', 'alasan_batal', 'dibatalkan_oleh_id', 'dibatalkan_pada'])]
class Tagihan extends Model
{
    use PunyaSlugAcak;

    /**
     * Nilai bawaan kolom yang tidak diisi saat dibuat.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'terbayar' => 0,
        'status' => 'belum_dibayar',
        'saldo_awal' => false,
        'potongan_keringanan' => 0,
    ];

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'bulan' => 'date',
            'nominal' => 'integer',
            'nominal_penuh' => 'integer',
            'potongan_keringanan' => 'integer',
            'terbayar' => 'integer',
            'jatuh_tempo' => 'date',
            'status' => StatusTagihan::class,
            'saldo_awal' => 'boolean',
            'lunas_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /**
     * Murid yang ditagih.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Pendaftaran PPDB asal tagihan biaya pendaftaran dan biaya penerimaan.
     *
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'pendaftaran_id');
    }

    /**
     * Jenis tagihan.
     *
     * @return BelongsTo<JenisTagihan, $this>
     */
    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisTagihan::class, 'jenis_tagihan_id');
    }

    /**
     * Penagihan massal asal tagihan ini. Kosong untuk tagihan satuan.
     *
     * @return BelongsTo<Penagihan, $this>
     */
    public function penagihan(): BelongsTo
    {
        return $this->belongsTo(Penagihan::class, 'penagihan_id');
    }

    /**
     * Keringanan per murid yang memotong nominal tagihan ini (spec 11.14).
     *
     * @return BelongsTo<KeringananMurid, $this>
     */
    public function keringananMurid(): BelongsTo
    {
        return $this->belongsTo(KeringananMurid::class, 'keringanan_murid_id');
    }

    /**
     * Nominal sebelum keringanan apa pun: `nominal_penuh` jika pernah diringankan, selain itu nominal sekarang.
     */
    public function nominalPenuh(): int
    {
        return $this->nominal_penuh ?? $this->nominal;
    }

    /**
     * Apakah tagihan ini pernah diberi keringanan satu tagihan atau tunggakan (bukan keringanan per murid).
     */
    public function pernahDiringankanManual(): bool
    {
        return $this->nominal_penuh !== null && $this->nominal_penuh - $this->nominal > $this->potongan_keringanan;
    }

    /**
     * Akun pembuat. Kosong jika dibuat otomatis oleh sistem.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dibuat_oleh_id');
    }

    /**
     * Sisa yang belum dibayar.
     */
    public function sisa(): int
    {
        return $this->status === StatusTagihan::Dibatalkan ? 0 : $this->nominal - $this->terbayar;
    }

    /**
     * Status dihitung dari `terbayar` dan `nominal` (alur 6, Status tagihan). Tagihan Dibatalkan tidak berubah.
     * Dipanggil setiap kali pembayaran, pembatalan pembayaran, atau pengembalian dicatat (Task 3.3). `lunas_pada` diisi
     * saat tagihan menjadi Lunas (juga karena keringanan) dan dikosongkan bila tidak lagi Lunas (Task 14.7).
     */
    public function perbaruiStatus(): void
    {
        if ($this->status === StatusTagihan::Dibatalkan) {
            return;
        }

        $sebelumnya = $this->status;

        $this->status = match (true) {
            $this->terbayar <= 0 => StatusTagihan::BelumDibayar,
            $this->terbayar >= $this->nominal => StatusTagihan::Lunas,
            default => StatusTagihan::Sebagian,
        };

        if ($this->status !== StatusTagihan::Lunas) {
            $this->lunas_pada = null;
        } elseif ($sebelumnya !== StatusTagihan::Lunas || $this->lunas_pada === null) {
            $this->lunas_pada = now();
        }
    }

    /**
     * Bagian pembayaran yang masuk ke tagihan ini, dari semua status pembayaran.
     *
     * @return HasMany<PembayaranTagihan, $this>
     */
    public function pembagian(): HasMany
    {
        return $this->hasMany(PembayaranTagihan::class, 'tagihan_id');
    }

    /**
     * Pengembalian uang dari tagihan ini.
     *
     * @return HasMany<Pengembalian, $this>
     */
    public function pengembalian(): HasMany
    {
        return $this->hasMany(Pengembalian::class, 'tagihan_id');
    }

    /**
     * Apakah tagihan ini sudah punya pembayaran yang Sah.
     */
    public function punyaPembayaranSah(): bool
    {
        // Daftar tagihan memuatnya sekaligus lewat denganPunyaPembayaranSah(). Action mengambil ulang barisnya, jadi
        // selalu bertanya ke database.
        if (array_key_exists('punya_pembayaran_sah', $this->attributes)) {
            return (bool) $this->attributes['punya_pembayaran_sah'];
        }

        return $this->pembagian()->whereHas('pembayaran', fn (Builder $q) => $q->where('status', StatusPembayaran::Sah))->exists();
    }

    /**
     * Ikut membaca apakah setiap tagihan punya pembayaran Sah, dalam kueri daftar yang sama.
     *
     * @param  Builder<Tagihan>  $query
     * @return Builder<Tagihan>
     */
    public function scopeDenganPunyaPembayaranSah(Builder $query): Builder
    {
        return $query->withExists(['pembagian as punya_pembayaran_sah' => fn (Builder $p) => $p
            ->whereHas('pembayaran', fn (Builder $q) => $q->where('status', StatusPembayaran::Sah))]);
    }

    /**
     * Apakah tagihan ini masih punya bukti transfer yang Menunggu verifikasi (alur 6, satu bukti per tagihan).
     */
    public function punyaBuktiMenunggu(): bool
    {
        return $this->pembagian()->whereHas('pembayaran', fn (Builder $q) => $q->where('status', StatusPembayaran::MenungguVerifikasi))->exists();
    }

    /**
     * Apakah tagihan ini boleh dicicil: jenisnya boleh dicicil, atau SPP yang dibuat alur PPDB, karena ikut dicicil
     * sebagai bagian dari total biaya penerimaan (alur 6, Jenis tagihan).
     */
    public function bolehDicicil(): bool
    {
        $jenis = $this->jenis;

        return $jenis->boleh_dicicil || ($this->pendaftaran_id !== null && $jenis->kode === KodeJenisTagihan::Spp);
    }

    /**
     * Berapa hari tagihan yang belum lunas sudah melewati jatuh temponya. Nol jika lunas, dibatalkan, atau belum lewat.
     */
    public function hariLewat(): int
    {
        if (! in_array($this->status, StatusTagihan::belumLunas(), true) || $this->jatuh_tempo->greaterThanOrEqualTo(today())) {
            return 0;
        }

        return (int) $this->jatuh_tempo->diffInDays(today());
    }

    /**
     * Nama anak yang ditagih: nama murid, atau nama anak di pendaftaran jika belum menjadi murid.
     */
    public function namaAnak(): string
    {
        return $this->murid_id !== null ? $this->murid->nama_lengkap : (string) $this->pendaftaran?->nama_lengkap;
    }

    /**
     * Akun yang dikabari tentang tagihan ini: wali murid yang Aktif atau Belum aktif, atau akun pendaftar jika anaknya
     * belum menjadi murid.
     *
     * @return list<Akun>
     */
    public function akunPenerimaKabar(): array
    {
        $akun = $this->murid_id !== null ? $this->murid->wali->all() : array_filter([$this->pendaftaran?->akun]);

        return array_values(array_filter($akun, fn (Akun $a): bool => in_array($a->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true)));
    }

    /**
     * Label tagihan untuk pesan dan pilihan: nama tagihan dan nama anak.
     */
    public function label(): string
    {
        return "{$this->nama} {$this->namaAnak()}";
    }

    /**
     * Tagihan yang masih harus dibayar: Belum dibayar atau Sebagian.
     *
     * @param  Builder<Tagihan>  $query
     * @return Builder<Tagihan>
     */
    public function scopeBelumLunas(Builder $query): Builder
    {
        return $query->whereIn('status', StatusTagihan::belumLunas());
    }

    /**
     * Tunggakan (alur 6): belum lunas dan jatuh temponya sudah lewat pada tanggal itu (bawaan hari ini).
     *
     * @param  Builder<Tagihan>  $query
     * @return Builder<Tagihan>
     */
    public function scopeTunggakan(Builder $query, ?CarbonInterface $pada = null): Builder
    {
        return $query->belumLunas()->where('jatuh_tempo', '<', ($pada ?? now())->toDateString());
    }
}
