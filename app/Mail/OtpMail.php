<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OtpMail extends Mailable
{
    public function __construct(
        public readonly string $tujuan,
        public readonly string $kode,
        public readonly int $menitBerlaku,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: match ($this->tujuan) {
            'reset_kata_sandi' => 'Kode pemulihan kata sandi '.config('app.name'),
            default => 'Kode verifikasi email '.config('app.name'),
        });
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp');
    }
}
