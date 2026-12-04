<?php

namespace App\Notifications\Sistem;

use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use App\Notifications\Sistem\Concerns\EmailPenting;
use App\Support\Pengaturan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email berisi tautan aktivasi akun baru atau aktivasi ulang akun yang nonaktif otomatis.
 * Masuk antrean penting, karena pengguna sedang menunggunya (arsi 3).
 */
class TautanAktivasi extends Notification implements ShouldQueue
{
    use EmailPenting;
    use Queueable;

    /**
     * Menyimpan alamat tautan dan jenisnya. `$mandiri` berarti akun didaftarkan sendiri lewat halaman PPDB, bukan
     * dibuatkan sekolah, sehingga kalimat pembukanya berbeda.
     */
    public function __construct(public string $url, public JenisToken $jenis, public bool $mandiri = false)
    {
        $this->sebagaiEmailPenting();
    }

    /**
     * Nama jenis email yang tampil di daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Tautan aktivasi akun';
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
        $ulang = $this->jenis === JenisToken::AktivasiUlang;
        $berlaku = $ulang ? '24 jam' : '7 hari';

        return (new MailMessage)
            ->subject($ulang ? 'Aktifkan kembali akun '.app(Pengaturan::class)->namaAplikasi() : 'Aktifkan akun '.app(Pengaturan::class)->namaAplikasi())
            ->greeting("Assalamu'alaikum, {$notifiable->nama}")
            ->line(match (true) {
                $ulang => 'Akun Anda sempat dinonaktifkan karena tidak ada lagi anak yang bersekolah. Tekan tombol di bawah untuk mengaktifkannya kembali.',
                $this->mandiri => 'Terima kasih sudah mendaftar PPDB. Tekan tombol di bawah untuk membuat kata sandi dan mengaktifkan akun Anda.',
                default => 'Akun Anda sudah dibuatkan oleh sekolah. Tekan tombol di bawah untuk membuat kata sandi dan mengaktifkan akun.',
            })
            ->action($ulang ? 'Aktifkan kembali' : 'Aktifkan akun', $this->url)
            ->line("Tautan ini berlaku {$berlaku} dan hanya dapat dipakai sekali.")
            ->line($this->mandiri ? 'Jika Anda tidak merasa mendaftar, abaikan email ini.' : 'Jika Anda tidak merasa terdaftar di sekolah kami, abaikan email ini.')
            ->salutation('Salam, '.app(Pengaturan::class)->namaAplikasi());
    }
}
