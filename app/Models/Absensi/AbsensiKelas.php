<?php

namespace App\Models\Absensi;

use App\Models\Kesiswaan\Kelas;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Penanda bahwa absensi satu kelas pada satu tanggal sudah disimpan (db absensi_kelas). Hari efektif tanpa baris
 * ini berstatus Belum diisi.
 *
 * @property int $id
 * @property int $kelas_id
 * @property Carbon $tanggal
 * @property int $disimpan_oleh_id
 */
#[Table('absensi_kelas')]
#[Fillable(['kelas_id', 'tanggal', 'disimpan_oleh_id'])]
class AbsensiKelas extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    /**
     * Kelas yang absensinya disimpan.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Akun yang pertama kali menyimpan.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function penyimpan(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'disimpan_oleh_id');
    }
}
