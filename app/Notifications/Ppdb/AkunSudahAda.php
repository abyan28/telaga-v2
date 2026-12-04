<?php

namespace App\Notifications\Ppdb;

use App\Models\Sistem\Akun;
use App\Notifications\Sistem\Concerns\EmailPenting;
use App\Support\Pengaturan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Jawaban pendaftaran akun PPDB untuk email yang sudah milik akun Aktif: akun tidak dibuat lagi, dan pemiliknya
 * diarahkan masuk untuk mengisi formulir (alur 3, keputusan pemilik projek 2026-12-04).
 */
class AkunSudahAda extends Notification implements ShouldQueue
{
    use EmailPenting;
    use Queueable;

    /**
     * Masuk antrean penting seperti email akun lainnya.
     */
    public function __construct()
    {
        $this->sebagaiEmailPenting();
    }

    /**
     * Nama jenis email yang tampil di daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Pemberitahuan akun PPDB sudah ada';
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
        $aplikasi = app(Pengaturan::class)->namaAplikasi();

        return (new MailMessage)
            ->subject("Anda sudah punya akun {$aplikasi}")
            ->greeting("Assalamu'alaikum, {$notifiable->nama}")
            ->line('Kami menerima permintaan pendaftaran akun PPDB dengan email ini. Email ini sudah terdaftar, jadi Anda tidak perlu membuat akun baru.')
            ->line('Silakan masuk dengan akun Anda untuk mengisi formulir pendaftaran anak. Jika lupa kata sandi, pakai tautan "Lupa kata sandi" di halaman masuk.')
            ->action('Masuk', route('login'))
            ->line('Jika Anda tidak memintanya, abaikan email ini.')
            ->salutation('Salam, '.$aplikasi);
    }
}
