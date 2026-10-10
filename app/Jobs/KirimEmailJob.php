<?php

namespace App\Jobs;

use App\Models\RiwayatPengirimanEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mengirim satu email dan memperbarui `riwayat_pengiriman_email`. Idempoten: email yang sudah
 * `terkirim` tidak dikirim ulang saat job dicoba lagi. Payload job dienkripsi (`ShouldBeEncrypted`)
 * karena Mailable OTP memuat kode; kode tidak pernah ditulis ke log atau tabel riwayat.
 */
class KirimEmailJob implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(
        public readonly int $idRiwayat,
        public readonly Mailable $mailable,
    ) {}

    public function handle(): void
    {
        $riwayat = RiwayatPengirimanEmail::query()->find($this->idRiwayat);

        if ($riwayat === null || $riwayat->status === 'terkirim') {
            return;
        }

        $riwayat->forceFill(['percobaan' => $riwayat->percobaan + 1])->save();

        Mail::to($riwayat->penerima)->send($this->mailable);

        $riwayat->forceFill(['status' => 'terkirim', 'kode_error' => null])->save();
    }

    /**
     * Dipanggil setelah percobaan habis. Hanya nama kelas galat yang disimpan (tanpa pesan/rahasia).
     */
    public function failed(Throwable $e): void
    {
        RiwayatPengirimanEmail::query()->whereKey($this->idRiwayat)->update([
            'status' => 'gagal',
            'kode_error' => substr(class_basename($e), 0, 100),
        ]);
    }
}
