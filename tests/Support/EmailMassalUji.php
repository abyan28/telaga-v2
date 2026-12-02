<?php

namespace Tests\Support;

use App\Notifications\Sistem\Concerns\EmailMassal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email massal khusus tes, mewakili email tagihan, pembayaran, dan rapor yang dibuat di tahap berikutnya.
 */
class EmailMassalUji extends Notification implements ShouldQueue
{
    use EmailMassal;
    use Queueable;

    public function __construct()
    {
        $this->sebagaiEmailMassal();
    }

    /**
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
        return (new MailMessage)->subject('Massal')->line('Isi massal.');
    }
}
