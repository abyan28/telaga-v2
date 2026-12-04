<?php

namespace App\Models\Ppdb;

use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu baris riwayat status pendaftaran (alur 5; db riwayat_pendaftaran). Hanya ditambah, tidak pernah diubah.
 * Pelaku kosong berarti perubahan otomatis oleh sistem.
 *
 * @property int $id
 * @property int $pendaftaran_id
 * @property StatusPendaftaran|null $status_lama
 * @property StatusPendaftaran $status_baru
 * @property string|null $catatan
 * @property int|null $oleh_id
 * @property Carbon|null $created_at
 */
#[Table('riwayat_pendaftaran')]
#[Fillable(['pendaftaran_id', 'status_lama', 'status_baru', 'catatan', 'oleh_id'])]
class RiwayatPendaftaran extends Model
{
    public const UPDATED_AT = null;

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status_lama' => StatusPendaftaran::class,
            'status_baru' => StatusPendaftaran::class,
        ];
    }

    /**
     * Pendaftaran pemilik riwayat ini.
     *
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'pendaftaran_id');
    }

    /**
     * Akun yang mengubah status, atau null untuk sistem.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function oleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'oleh_id');
    }
}
