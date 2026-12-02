<?php

namespace App\Models\Sistem;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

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
    /** Teks yang tampil jika isi pekerjaan tidak dapat dibaca. */
    public const TIDAK_TERBACA = '(tidak terbaca)';

    /** @var SendQueuedNotifications|false|null Isi pekerjaan yang sudah dibaca, false jika gagal dibaca. */
    private SendQueuedNotifications|false|null $isi = null;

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
     * Penerima email: nama dan alamat untuk akun, alamat saja untuk penerima tanpa akun (misalnya email baru
     * pada ganti email).
     */
    public function penerima(): string
    {
        $isi = $this->isi();

        if ($isi === false) {
            return self::TIDAK_TERBACA;
        }

        $daftar = [];

        foreach ($isi->notifiables as $penerima) {
            if ($penerima instanceof AnonymousNotifiable) {
                $daftar[] = (string) ($penerima->routes['mail'] ?? self::TIDAK_TERBACA);
            } elseif ($penerima instanceof Akun) {
                $daftar[] = "{$penerima->nama} <{$penerima->email}>";
            } else {
                $daftar[] = self::TIDAK_TERBACA;
            }
        }

        return $daftar === [] ? self::TIDAK_TERBACA : implode(', ', $daftar);
    }

    /**
     * Jenis email, dari `labelJenis()` kelas notifikasinya, atau nama kelasnya jika tidak ada.
     */
    public function jenis(): string
    {
        $isi = $this->isi();

        if ($isi === false) {
            return self::TIDAK_TERBACA;
        }

        $kelas = $isi->notification::class;

        return method_exists($kelas, 'labelJenis') ? $kelas::labelJenis() : class_basename($kelas);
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
     * Membaca isi pekerjaan sekali. Isi yang rusak, atau yang akunnya sudah tidak ada, menghasilkan false
     * agar halaman daftar tidak galat.
     */
    private function isi(): SendQueuedNotifications|false
    {
        if ($this->isi !== null) {
            return $this->isi;
        }

        try {
            $perintah = json_decode($this->payload, true)['data']['command'] ?? null;
            $objek = is_string($perintah) ? unserialize($perintah) : null;
        } catch (Throwable) {
            $objek = null;
        }

        return $this->isi = $objek instanceof SendQueuedNotifications ? $objek : false;
    }
}
