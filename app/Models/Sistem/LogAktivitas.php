<?php

namespace App\Models\Sistem;

use App\Enums\Sistem\AksiLog;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Satu baris log aktivitas (alur 2). Hanya ditambah: mengubah atau menghapus baris
 * lewat model ditolak, dan aplikasi tidak menyediakan cara lain (arsi 4, Log aktivitas).
 * Pencatatan dilakukan lewat App\Actions\Sistem\CatatLog.
 *
 * @property int $id
 * @property int|null $akun_id
 * @property string $aksi
 * @property string|null $subjek_tipe
 * @property int|null $subjek_id
 * @property string $keterangan
 * @property array<string, mixed>|null $nilai_lama
 * @property array<string, mixed>|null $nilai_baru
 * @property array<string, mixed>|null $data_tambahan
 * @property string|null $kode_kelompok
 * @property string|null $ip
 * @property string|null $user_agent
 * @property Carbon $created_at
 */
#[Table('log_aktivitas')]
#[Fillable(['akun_id', 'aksi', 'subjek_tipe', 'subjek_id', 'keterangan', 'nilai_lama', 'nilai_baru', 'data_tambahan', 'kode_kelompok', 'ip', 'user_agent'])]
class LogAktivitas extends Model
{
    public const UPDATED_AT = null;

    /**
     * Menolak perubahan dan penghapusan baris yang sudah ada.
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Log aktivitas tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Log aktivitas tidak dapat dihapus.'));
    }

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nilai_lama' => 'array',
            'nilai_baru' => 'array',
            'data_tambahan' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Akun pelaku. Kosong untuk login gagal dengan akun yang tidak dikenal dan tugas otomatis sistem.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Nama aksi yang mudah dibaca.
     */
    public function labelAksi(): string
    {
        return AksiLog::labelDari($this->aksi);
    }
}
