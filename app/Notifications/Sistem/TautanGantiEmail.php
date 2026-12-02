<?php

namespace App\Notifications\Sistem;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email ke alamat baru untuk mengonfirmasi penggantian email akun (alur 3).
 */
class TautanGantiEmail extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Menyimpan alamat tautan dan nama pemilik akun.
     */
    public function __construct(public string $url, public string $nama)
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
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Konfirmasi email baru '.config('app.name'))
            ->greeting("Assalamu'alaikum, {$this->nama}")
            ->line('Anda meminta alamat email ini dipakai untuk akun Anda. Email baru berlaku setelah Anda menekan tombol di bawah.')
            ->action('Konfirmasi email', $this->url)
            ->line('Tautan ini berlaku 24 jam dan hanya dapat dipakai sekali.')
            ->line('Jika Anda tidak memintanya, abaikan email ini.')
            ->salutation('Salam, '.config('app.name'));
    }
}
