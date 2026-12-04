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
 * Jawaban "Lupa kata sandi" dan pendaftaran akun PPDB untuk akun yang dinonaktifkan sekolah (nonaktif manual).
 * Tidak berisi tautan, karena akun ini hanya dapat diaktifkan oleh sekolah (alur 3).
 */
class AkunDinonaktifkan extends Notification implements ShouldQueue
{
    use EmailPenting;
    use Queueable;

    /**
     * Masuk antrean penting seperti email akun lainnya. `$dariPpdb` untuk jawaban pendaftaran akun PPDB.
     */
    public function __construct(public bool $dariPpdb = false)
    {
        $this->sebagaiEmailPenting();
    }

    /**
     * Nama jenis email yang tampil di daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Pemberitahuan akun nonaktif';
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
        return (new MailMessage)
            ->subject('Akun '.app(Pengaturan::class)->namaAplikasi().' Anda sedang nonaktif')
            ->greeting("Assalamu'alaikum, {$notifiable->nama}")
            ->line($this->dariPpdb
                ? 'Kami menerima permintaan pendaftaran akun PPDB dengan email ini. Email ini milik akun yang sedang dinonaktifkan oleh sekolah, sehingga belum dapat dipakai untuk mendaftar.'
                : 'Kami menerima permintaan atur ulang kata sandi untuk akun Anda. Akun ini sedang dinonaktifkan oleh sekolah, sehingga kata sandinya tidak dapat diatur ulang.')
            ->line('Jika Anda masih memerlukan akun ini, silakan hubungi sekolah untuk mengaktifkannya kembali.')
            ->line('Jika Anda tidak memintanya, abaikan email ini.')
            ->salutation('Salam, '.app(Pengaturan::class)->namaAplikasi());
    }
}
