<?php

namespace App\Models\Absensi;

use App\Enums\Absensi\StatusPengajuanIzin;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Pengajuan ketidakhadiran seorang pegawai (alur 10, db pengajuan_ketidakhadiran).
 *
 * @property int $id
 * @property int $akun_id
 * @property int $jenis_ketidakhadiran_id
 * @property Carbon $tanggal_mulai
 * @property Carbon $tanggal_selesai
 * @property string $keterangan
 * @property string|null $lampiran
 * @property StatusPengajuanIzin $status
 * @property int|null $diproses_oleh_id
 * @property Carbon|null $diproses_pada
 * @property string|null $alasan_tolak
 * @property Carbon|null $dibatalkan_pada
 * @property Carbon $created_at
 * @property-read Akun $pegawai
 * @property-read JenisKetidakhadiran $jenis
 * @property-read Akun|null $pemroses
 */
#[Table('pengajuan_ketidakhadiran')]
#[Fillable(['akun_id', 'jenis_ketidakhadiran_id', 'tanggal_mulai', 'tanggal_selesai', 'keterangan', 'lampiran', 'status', 'diproses_oleh_id', 'diproses_pada', 'alasan_tolak', 'dibatalkan_pada'])]
class PengajuanKetidakhadiran extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'status' => StatusPengajuanIzin::class,
            'diproses_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /**
     * Pegawai yang mengajukan.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Jenis ketidakhadiran.
     *
     * @return BelongsTo<JenisKetidakhadiran, $this>
     */
    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisKetidakhadiran::class, 'jenis_ketidakhadiran_id');
    }

    /**
     * Akun yang menerima atau menolak.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diproses_oleh_id');
    }

    /**
     * Pengajuan yang menunggu diproses.
     *
     * @param  Builder<PengajuanKetidakhadiran>  $query
     * @return Builder<PengajuanKetidakhadiran>
     */
    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where('status', StatusPengajuanIzin::Diajukan);
    }

    /**
     * Pengajuan yang masih mengikat tanggalnya: Diajukan atau Diterima.
     *
     * @param  Builder<PengajuanKetidakhadiran>  $query
     * @return Builder<PengajuanKetidakhadiran>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', [StatusPengajuanIzin::Diajukan, StatusPengajuanIzin::Diterima]);
    }

    /**
     * Rentang tanggal sebagai teks, misalnya "18/08/2027 sampai 20/08/2027" atau "18/08/2027".
     */
    public function rentang(): string
    {
        $mulai = $this->tanggal_mulai->format('d/m/Y');

        return $this->tanggal_mulai->isSameDay($this->tanggal_selesai) ? $mulai : $mulai.' sampai '.$this->tanggal_selesai->format('d/m/Y');
    }

    /**
     * Jumlah hari kerja dalam rentang.
     */
    public function jumlahHariKerja(): int
    {
        return count(app(KalenderSekolah::class)->hariKerjaDalam($this->tanggal_mulai, $this->tanggal_selesai));
    }

    /**
     * Apakah lampiran wajib ada sebelum pengajuan dapat diterima (alur 10, Jenis ketidakhadiran).
     */
    public function wajibBukti(): bool
    {
        $batas = $this->jenis->batas_hari_tanpa_bukti;

        return $batas !== null && $this->jumlahHariKerja() > $batas;
    }
}
