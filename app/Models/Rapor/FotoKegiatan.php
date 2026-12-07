<?php

namespace App\Models\Rapor;

use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu foto di galeri kegiatan satu kelas pada satu semester (alur 9, Foto lampiran; db foto_kegiatan). Berkasnya
 * privat di disk `local` dan dibuka lewat rute /berkas/foto-kegiatan/{id}.
 *
 * @property int $id
 * @property int $kelas_id
 * @property int $semester_id
 * @property string $berkas
 * @property int $ukuran
 * @property string|null $keterangan
 * @property int $diunggah_oleh_id
 */
#[Table('foto_kegiatan')]
#[Fillable(['kelas_id', 'semester_id', 'berkas', 'ukuran', 'keterangan', 'diunggah_oleh_id'])]
class FotoKegiatan extends Model
{
    /**
     * Kelas pemilik galeri.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Semester galeri.
     *
     * @return BelongsTo<Semester, $this>
     */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    /**
     * Akun yang mengunggah.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diunggah_oleh_id');
    }

    /**
     * Baris lampiran rapor yang memakai foto ini.
     *
     * @return HasMany<RaporLampiran, $this>
     */
    public function dipakai(): HasMany
    {
        return $this->hasMany(RaporLampiran::class, 'foto_kegiatan_id');
    }
}
