<?php

namespace Tests\Support;

use App\Notifications\Sistem\Concerns\EmailPenting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use RuntimeException;

/**
 * Email penting khusus tes. Gagal saat dikirim selama `$gagal` bernilai true, untuk menguji
 * percobaan ulang, daftar email gagal, dan kirim ulang.
 */
class EmailPentingUji extends Notification implements ShouldQueue
{
    use EmailPenting;
    use Queueable;

    /** Jika true, pengiriman melempar galat. */
    public static bool $gagal = false;

    public function __construct()
    {
        $this->sebagaiEmailPenting();
    }

    /**
     * Nama jenis email di daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Email uji';
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Isi email. Melempar galat selama `$gagal` true.
     */
    public function toMail(object $notifiable): MailMessage
    {
        if (self::$gagal) {
            throw new RuntimeException('Pengirim menolak: alamat tujuan tidak valid');
        }

        return (new MailMessage)->subject('Uji')->line('Isi uji.');
    }
}
