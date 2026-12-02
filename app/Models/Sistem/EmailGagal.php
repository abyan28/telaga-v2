<?php

namespace App\Models\Sistem;

use App\Support\PekerjaanEmail;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Email yang tetap gagal setelah dicoba ulang (arsi 3, Daftar email gagal). Memetakan tabel bawaan
 * `failed_jobs`, dan hanya memuat pekerjaan pengiriman notifikasi. Hanya dibaca: pengiriman ulang
 * lewat App\Actions\Sistem\KirimUlangEmailGagal.
 *
 * @property int $id
 * @property string $uuid
 * @property string $connection
 * @property string $queue
 * @property string $payload
 * @property string $exception
 * @property Carbon $failed_at
 */
#[Table('failed_jobs', timestamps: false)]
class EmailGagal extends Model
{
    /** Isi pekerjaan yang sudah dibaca, agar payload tidak dibaca berulang kali. */
    private ?PekerjaanEmail $isi = null;

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'failed_at' => 'datetime',
        ];
    }

    /**
     * Hanya pekerjaan yang gagal mengirim notifikasi (email), bukan pekerjaan lain.
     *
     * @param  Builder<EmailGagal>  $query
     * @return Builder<EmailGagal>
     */
    public function scopeEmail(Builder $query): Builder
    {
        return $query->where('payload', 'like', '%SendQueuedNotifications%');
    }

    /**
     * Penerima email: nama dan alamat untuk akun, alamat saja untuk penerima tanpa akun.
     */
    public function penerima(): string
    {
        return $this->isi()->penerima();
    }

    /**
     * Jenis email, dari `labelJenis()` kelas notifikasinya, atau nama kelasnya jika tidak ada.
     */
    public function jenis(): string
    {
        return $this->isi()->jenis();
    }

    /**
     * Alasan gagal: baris pertama pesan galatnya, tanpa jejak panggilan.
     */
    public function alasan(): string
    {
        $baris = trim(Str::before($this->exception, "\n"));

        // Lokasi berkas di akhir baris (" in <berkas>:<baris>") tidak berguna bagi Admin.
        return Str::limit(preg_replace('/ in \S.*:\d+$/', '', $baris) ?? $baris, 300);
    }

    /**
     * Membaca isi pekerjaan sekali.
     */
    private function isi(): PekerjaanEmail
    {
        return $this->isi ??= PekerjaanEmail::dariPayload($this->payload);
    }
}
