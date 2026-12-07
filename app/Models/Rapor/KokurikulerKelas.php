<?php

namespace App\Models\Rapor;

use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uraian kegiatan kokurikuler satu kelas pada satu semester, yang tampil di rapor semua murid kelas itu (alur 9, db kokurikuler_kelas).
 *
 * @property int $id
 * @property int $kelas_id
 * @property int $semester_id
 * @property string $uraian
 * @property int $diubah_oleh_id
 */
#[Table('kokurikuler_kelas')]
#[Fillable(['kelas_id', 'semester_id', 'uraian', 'diubah_oleh_id'])]
class KokurikulerKelas extends Model
{
    /**
     * Kelas pemilik uraian.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Semester uraian.
     *
     * @return BelongsTo<Semester, $this>
     */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    /**
     * Akun yang terakhir mengubah.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diubah_oleh_id');
    }
}
