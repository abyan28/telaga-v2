<?php

namespace App\Models\Absensi;

use App\Enums\Absensi\StatusAbsensi;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Status kehadiran satu murid pada satu tanggal (db absensi_murid).
 *
 * @property int $id
 * @property int $murid_id
 * @property Carbon $tanggal
 * @property int $kelas_id
 * @property StatusAbsensi $status
 * @property string|null $keterangan
 * @property int|null $pengajuan_izin_id
 * @property int $diubah_oleh_id
 */
#[Table('absensi_murid')]
#[Fillable(['murid_id', 'tanggal', 'kelas_id', 'status', 'keterangan', 'pengajuan_izin_id', 'diubah_oleh_id'])]
class AbsensiMurid extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tanggal' => 'date', 'status' => StatusAbsensi::class];
    }

    /**
     * Murid yang diabsen.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Kelas tempat murid ditempatkan pada tanggal itu.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Akun yang terakhir mengisi atau mengubah.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diubah_oleh_id');
    }
}
