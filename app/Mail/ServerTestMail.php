<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ServerTestMail extends Mailable
{
    public function __construct(public string $reference, public string $sentAt) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Prueba EEDC] Verificación de correo · '.$this->reference);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.server-test', text: 'emails.server-test-text');
    }
}
