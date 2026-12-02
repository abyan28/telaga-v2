<?php

namespace App\Notifications\Sistem;

use App\Models\Sistem\Akun;
use App\Notifications\Sistem\Concerns\EmailPenting;
use App\Support\Pengaturan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email berisi tautan atur ulang kata sandi, berlaku 60 menit (arsi 4).
 */
class TautanAturUlangKataSandi extends Notification implements ShouldQueue
{
    use EmailPenting;
    use Queueable;

    /**
     * Menyimpan token dari password broker Laravel.
     */
    public function __construct(public string $token)
    {
        $this->sebagaiEmailPenting();
    }

    /**
     * Nama jenis email yang tampil di daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Atur ulang kata sandi';
    }

    /**
     * Dikirim lewat email saja.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Isi email.
     */
    public function toMail(Akun $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]);

        return (new MailMessage)
            ->subject('Atur ulang kata sandi '.app(Pengaturan::class)->namaAplikasi())
            ->greeting("Assalamu'alaikum, {$notifiable->nama}")
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.')
            ->action('Atur ulang kata sandi', $url)
            ->line('Tautan ini berlaku 60 menit dan hanya dapat dipakai sekali.')
            ->line('Jika Anda tidak memintanya, abaikan email ini. Kata sandi Anda tidak berubah.')
            ->salutation('Salam, '.app(Pengaturan::class)->namaAplikasi());
    }
}
