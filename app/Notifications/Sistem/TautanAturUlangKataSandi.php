<?php

namespace App\Notifications\Sistem;

use App\Models\Sistem\Akun;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email berisi tautan atur ulang kata sandi, berlaku 60 menit (arsi 4).
 */
class TautanAturUlangKataSandi extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Menyimpan token dari password broker Laravel.
     */
    public function __construct(public string $token)
    {
        $this->onQueue('penting');
        $this->afterCommit();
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
            ->subject('Atur ulang kata sandi '.config('app.name'))
            ->greeting("Assalamu'alaikum, {$notifiable->nama}")
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.')
            ->action('Atur ulang kata sandi', $url)
            ->line('Tautan ini berlaku 60 menit dan hanya dapat dipakai sekali.')
            ->line('Jika Anda tidak memintanya, abaikan email ini. Kata sandi Anda tidak berubah.')
            ->salutation('Salam, '.config('app.name'));
    }
}
