<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class UndanganAkunMail extends Mailable
{
    public function __construct(
        public readonly string $nama,
        public readonly string $tautan,
        public readonly int $jamBerlaku,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Undangan akun '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.undangan');
    }
}
