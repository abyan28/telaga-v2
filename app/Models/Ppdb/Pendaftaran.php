<?php

namespace App\Models\Ppdb;

use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Concerns\PunyaSlugAcak;
use App\Models\Concerns\RapikanHurufKapital;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Teks\HurufKapital;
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
 * @property int|null $total_biaya_penerimaan
 * @property Carbon|null $jatuh_tempo_penerimaan
 * @property-read PeriodePpdb $periode
 * @property string $slug
 */
#[Table('pendaftaran')]
#[Fillable([
    'nomor', 'periode_ppdb_id', 'akun_id', 'diisi_oleh_id', 'jenis', 'tingkat_id', 'status', 'nama_lengkap', 'nik',
    'jenis_kelamin', 'tanggal_lahir', 'data_formulir', 'dikirim_pada', 'murid_id', 'dikecualikan_pada',
    'dikecualikan_oleh_id', 'alasan_pengecualian', 'persen_potongan', 'nominal_potongan', 'total_biaya_penerimaan',
    'jatuh_tempo_penerimaan',
])]
class Pendaftaran extends Model
{
    use PunyaSlugAcak;
    use RapikanHurufKapital;

    /**
     * Merapikan huruf kapital isian formulir yang kuncinya sama dengan kolom murid yang dirapikan (Task 12.7).
     */
    protected static function booted(): void
    {
        static::saving(function (Pendaftaran $pendaftaran): void {
            $isian = $pendaftaran->data_formulir;

            if ($isian === null || ! $pendaftaran->isDirty('data_formulir')) {
                return;
            }

            foreach ((new Murid)->kolomHurufKapital() as $kolom) {
                if (is_string($isian[$kolom] ?? null)) {
                    $isian[$kolom] = HurufKapital::rapikan($isian[$kolom]);
                }
            }

            $pendaftaran->data_formulir = $isian;
        });
    }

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
            'total_biaya_penerimaan' => 'integer',
            'jatuh_tempo_penerimaan' => 'date',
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
     * Tagihan biaya pendaftaran yang berlaku (tidak Dibatalkan), atau null jika belum ditagih.
     */
    public function tagihanBiayaPendaftaran(): ?Tagihan
    {
        return $this->tagihan()
            ->where('status', '<>', StatusTagihan::Dibatalkan)
            ->whereHas('jenis', fn (Builder $jenis) => $jenis->where('kode', KodeJenisTagihan::BiayaPendaftaran))
            ->latest('id')
            ->first();
    }

    /**
     * Apakah biaya pendaftaran sudah Lunas, sehingga berkasnya boleh diperiksa (alur 5 langkah 1).
     */
    public function biayaPendaftaranLunas(): bool
    {
        return $this->tagihanBiayaPendaftaran()?->status === StatusTagihan::Lunas;
    }

    /**
     * Apakah semua dokumen wajib periode sudah Diterima.
     */
    public function semuaDokumenDiterima(): bool
    {
        $diterima = $this->dokumen()->where('status', StatusDokumen::Diterima)->pluck('jenis_dokumen_id')->all();

        return $this->periode->dokumenWajib->every(fn (JenisDokumen $jenis): bool => in_array($jenis->id, $diterima, false));
    }

    /**
     * Riwayat status terbaru, misalnya untuk membaca catatan perbaikan atau status sebelum keputusan.
     */
    public function riwayatTerakhir(): ?RiwayatPendaftaran
    {
        return RiwayatPendaftaran::query()->where('pendaftaran_id', $this->id)->latest('id')->first();
    }

    /**
     * Catatan permintaan perbaikan terakhir selama statusnya Perlu perbaikan. Dibaca dari Minta Perbaikan, bukan dari
     * Ubah Keputusan yang mengembalikan status itu, karena catatan di sana berisi alasan perubahan (Task 12.12).
     */
    public function catatanPerbaikan(): ?string
    {
        if ($this->status !== StatusPendaftaran::PerluPerbaikan) {
            return null;
        }

        return RiwayatPendaftaran::query()
            ->where('pendaftaran_id', $this->id)
            ->where('status_baru', StatusPendaftaran::PerluPerbaikan)
            ->whereIn('status_lama', [StatusPendaftaran::Dikirim, StatusPendaftaran::PerluPerbaikan])
            ->latest('id')
            ->value('catatan');
    }

    /**
     * Apakah pendaftaran ini dibuat sekolah (spec 4.4): pindahan, peralihan, atau PPDB yang diisi Operator atas nama wali.
     */
    public function dibuatSekolah(): bool
    {
        return $this->jenis !== JenisPendaftaran::Ppdb || $this->diisi_oleh_id !== $this->akun_id;
    }

    /**
     * Pendaftaran yang dibuat sekolah, pasangan kueri `dibuatSekolah()`.
     *
     * @param  Builder<Pendaftaran>  $query
     * @return Builder<Pendaftaran>
     */
    public function scopeDibuatSekolah(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('jenis', '<>', JenisPendaftaran::Ppdb)
            ->orWhereColumn('diisi_oleh_id', '<>', 'akun_id'));
    }

    /**
     * Nama anak dan nomor pendaftaran, misalnya "Budi (2027-0001)".
     */
    public function label(): string
    {
        return $this->nomor === null ? $this->nama_lengkap : "{$this->nama_lengkap} ({$this->nomor})";
    }

    /**
     * Pendaftaran yang biaya pendaftarannya sudah Lunas (`$lunas` true) atau belum (`$lunas` false), dari tagihan biaya
     * pendaftaran yang tidak Dibatalkan.
     *
     * @param  Builder<Pendaftaran>  $query
     * @return Builder<Pendaftaran>
     */
    public function scopeBiayaPendaftaranLunas(Builder $query, bool $lunas = true): Builder
    {
        $syarat = fn (Builder $tagihan) => $tagihan
            ->where('status', StatusTagihan::Lunas)
            ->whereHas('jenis', fn (Builder $jenis) => $jenis->where('kode', KodeJenisTagihan::BiayaPendaftaran));

        return $lunas ? $query->whereHas('tagihan', $syarat) : $query->whereDoesntHave('tagihan', $syarat);
    }

    /**
     * Pendaftaran Dikirim yang biaya pendaftarannya belum Lunas dan sudah lewat jatuh tempo (alur 5 langkah 1).
     *
     * @param  Builder<Pendaftaran>  $query
     * @return Builder<Pendaftaran>
     */
    public function scopeLewatBatasBayar(Builder $query): Builder
    {
        return $query->where('status', StatusPendaftaran::Dikirim)
            ->whereHas('tagihan', fn (Builder $tagihan) => $tagihan
                ->whereIn('status', [StatusTagihan::BelumDibayar, StatusTagihan::Sebagian])
                ->whereDate('jatuh_tempo', '<', today())
                ->whereHas('jenis', fn (Builder $jenis) => $jenis->where('kode', KodeJenisTagihan::BiayaPendaftaran)));
    }

    /**
     * Keadaan biaya pendaftaran untuk tabel: Lunas, Menunggu verifikasi, Lewat batas, Belum dibayar, atau null jika
     * belum ditagih.
     */
    public function keadaanBiayaPendaftaran(): ?string
    {
        $tagihan = $this->tagihanBiayaPendaftaran();

        return match (true) {
            $tagihan === null => null,
            $tagihan->status === StatusTagihan::Lunas => 'Lunas',
            $tagihan->punyaBuktiMenunggu() => 'Menunggu verifikasi',
            $tagihan->jatuh_tempo->lt(today()) => 'Lewat batas',
            default => 'Belum dibayar',
        };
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

    /**
     * Nama anak. Isian di data_formulir dirapikan di booted().
     *
     * @return list<string>
     */
    protected function kolomHurufKapital(): array
    {
        return ['nama_lengkap'];
    }
}
