<?php

namespace App\Notifications\Sistem;

use App\Notifications\Sistem\Concerns\EmailPenting;
use App\Support\Pengaturan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email ke alamat baru untuk mengonfirmasi penggantian email akun (alur 3).
 */
class TautanGantiEmail extends Notification implements ShouldQueue
{
    use EmailPenting;
    use Queueable;

    /**
     * Menyimpan alamat tautan dan nama pemilik akun.
     */
    public function __construct(public string $url, public string $nama)
    {
        $this->sebagaiEmailPenting();
    }

    /**
     * Nama jenis email yang tampil di daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Konfirmasi ganti email';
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
            ->subject('Konfirmasi email baru '.app(Pengaturan::class)->namaAplikasi())
            ->greeting("Assalamu'alaikum, {$this->nama}")
            ->line('Anda meminta alamat email ini dipakai untuk akun Anda. Email baru berlaku setelah Anda menekan tombol di bawah.')
            ->action('Konfirmasi email', $this->url)
            ->line('Tautan ini berlaku 24 jam dan hanya dapat dipakai sekali.')
            ->line('Jika Anda tidak memintanya, abaikan email ini.')
            ->salutation('Salam, '.app(Pengaturan::class)->namaAplikasi());
    }
}
