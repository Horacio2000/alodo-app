<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Message envoyé par « php artisan alodo:test-email » : vérifie la configuration et montre le modèle des e-mails. */
class TestEmail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Alodo : test d\'envoi d\'e-mail');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.test', text: 'mail.test-text');
    }
}
