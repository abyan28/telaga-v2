<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\KategoriKeringanan;
use App\Enums\Keuangan\SasaranKeringanan;
use App\Enums\Keuangan\StatusKeringanan;
use App\Models\Kesiswaan\Murid;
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
 * Keringanan persen yang melekat pada satu murid untuk satu sasaran (alur 6 Keringanan, spec 11.14). Satu baris satu
 * keputusan: persennya tidak pernah diubah. Mengubah persen berarti pengajuan baru yang menggantikan yang lama. Keterangan
 * dan kategori hanya untuk staf.
 *
 * @property int $id
 * @property int $murid_id
 * @property SasaranKeringanan $sasaran
 * @property int $persen
 * @property KategoriKeringanan $kategori
 * @property string $keterangan
 * @property Carbon|null $berlaku_mulai
 * @property Carbon|null $berlaku_sampai
 * @property StatusKeringanan $status
 * @property int|null $diajukan_oleh_id
 * @property Carbon $diajukan_pada
 * @property int|null $diputuskan_oleh_id
 * @property Carbon|null $diputuskan_pada
 * @property string|null $catatan_keputusan
 * @property string|null $alasan_pencabutan
 * @property int|null $pencabutan_diajukan_oleh_id
 * @property Carbon|null $pencabutan_diajukan_pada
 * @property int|null $diakhiri_oleh_id
 * @property Carbon|null $diakhiri_pada
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Murid $murid
 * @property-read Akun|null $diajukanOleh
 * @property-read Akun|null $diputuskanOleh
 * @property-read Akun|null $pencabutanDiajukanOleh
 */
#[Table('keringanan_murid')]
#[Fillable(['murid_id', 'sasaran', 'persen', 'kategori', 'keterangan', 'berlaku_mulai', 'berlaku_sampai', 'status', 'diajukan_oleh_id', 'diajukan_pada', 'diputuskan_oleh_id', 'diputuskan_pada', 'catatan_keputusan', 'alasan_pencabutan', 'pencabutan_diajukan_oleh_id', 'pencabutan_diajukan_pada', 'diakhiri_oleh_id', 'diakhiri_pada'])]
class KeringananMurid extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sasaran' => SasaranKeringanan::class,
            'persen' => 'integer',
            'kategori' => KategoriKeringanan::class,
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
            'status' => StatusKeringanan::class,
            'diajukan_pada' => 'datetime',
            'diputuskan_pada' => 'datetime',
            'pencabutan_diajukan_pada' => 'datetime',
            'diakhiri_pada' => 'datetime',
        ];
    }

    /**
     * Murid penerima keringanan.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Akun pengaju.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function diajukanOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diajukan_oleh_id');
    }

    /**
     * Akun yang menyetujui atau menolak.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function diputuskanOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diputuskan_oleh_id');
    }

    /**
     * Akun yang mengajukan pencabutan yang sedang menunggu.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pencabutanDiajukanOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'pencabutan_diajukan_oleh_id');
    }

    /**
     * Tagihan yang nominalnya dipotong keringanan ini.
     *
     * @return HasMany<Tagihan, $this>
     */
    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'keringanan_murid_id');
    }

    /**
     * Apakah pencabutannya sedang menunggu persetujuan.
     */
    public function pencabutanMenunggu(): bool
    {
        return $this->status === StatusKeringanan::Berlaku && $this->pencabutan_diajukan_pada !== null;
    }

    /**
     * Apakah keringanan ini berlaku untuk SPP bulan itu (keringanan SPP yang Berakhir tetap berlaku sampai
     * `berlaku_sampai`-nya), atau untuk Biaya Masuk selama Berlaku. Setara dengan HitungKeringanan::sppBerlaku().
     */
    public function berlakuPada(CarbonInterface $bulan): bool
    {
        if ($this->sasaran === SasaranKeringanan::BiayaMasuk) {
            return $this->status === StatusKeringanan::Berlaku;
        }

        if (! in_array($this->status, [StatusKeringanan::Berlaku, StatusKeringanan::Berakhir], true)) {
            return false;
        }

        $tanggal = $bulan->copy()->startOfMonth()->toDateString();

        return $this->berlaku_mulai !== null
            && $this->berlaku_mulai->toDateString() <= $tanggal
            && ($this->berlaku_sampai === null || $this->berlaku_sampai->toDateString() >= $tanggal);
    }

    /**
     * Masa berlaku untuk dibaca pengguna, misalnya "Juli 2027 – Juni 2028" atau "mulai Juli 2027". Kosong untuk
     * Biaya Masuk.
     */
    public function masaBerlaku(): string
    {
        if ($this->sasaran === SasaranKeringanan::BiayaMasuk || $this->berlaku_mulai === null) {
            return '–';
        }

        $mulai = $this->berlaku_mulai->translatedFormat('F Y');

        // Diganti oleh keringanan baru yang mulai di bulan yang sama: berakhir sebelum sempat mulai.
        if ($this->berlaku_sampai !== null && $this->berlaku_sampai->lt($this->berlaku_mulai)) {
            return 'Digantikan sebelum berlaku';
        }

        return $this->berlaku_sampai === null ? "mulai {$mulai}" : "{$mulai} – {$this->berlaku_sampai->translatedFormat('F Y')}";
    }

    /**
     * Label pendek, misalnya "SPP 50%".
     */
    public function label(): string
    {
        return "{$this->sasaran->label()} {$this->persen}%";
    }

    /**
     * Keringanan yang sedang Berlaku untuk sasaran itu.
     *
     * @param  Builder<KeringananMurid>  $query
     * @return Builder<KeringananMurid>
     */
    public function scopeBerlaku(Builder $query, SasaranKeringanan $sasaran): Builder
    {
        return $query->where('status', StatusKeringanan::Berlaku)->where('sasaran', $sasaran);
    }

    /**
     * Yang menunggu keputusan Kepala RA: pengajuan baru atau pencabutan.
     *
     * @param  Builder<KeringananMurid>  $query
     * @return Builder<KeringananMurid>
     */
    public function scopeMenungguKeputusan(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('status', StatusKeringanan::Diajukan)
            ->orWhere(fn (Builder $cabut) => $cabut->where('status', StatusKeringanan::Berlaku)->whereNotNull('pencabutan_diajukan_pada')));
    }
}
