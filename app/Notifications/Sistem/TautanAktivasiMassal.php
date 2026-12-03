<?php

namespace App\Notifications\Sistem;

use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use App\Notifications\Sistem\Concerns\EmailMassal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tautan aktivasi yang dikirim Operator ke banyak wali sekaligus (alur 3, Tautan aktivasi). Isinya sama dengan
 * TautanAktivasi, tetapi masuk antrean `massal` dan dibatasi jatah email harian, agar tidak menghabiskan
 * kuota email penting.
 */
class TautanAktivasiMassal extends Notification implements ShouldQueue
{
    use EmailMassal;
    use Queueable;

    /**
     * Menyimpan alamat tautan dan jenisnya.
     */
    public function __construct(public string $url, public JenisToken $jenis)
    {
        $this->sebagaiEmailMassal();
    }

    /**
     * Nama jenis email yang tampil di daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Tautan aktivasi akun (massal)';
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
     * Isi email sama dengan tautan aktivasi satuan.
     */
    public function toMail(Akun $notifiable): MailMessage
    {
        return (new TautanAktivasi($this->url, $this->jenis))->toMail($notifiable);
    }
}
