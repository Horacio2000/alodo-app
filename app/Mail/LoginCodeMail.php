<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * E-mail de connexion (lot 11) : le code à 6 chiffres et, pour un compte existant,
 * un « lien magique » qui connecte sans recopier le code.
 */
class LoginCodeMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $code,
        public ?string $link,
        public int $ttlMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Votre code Alodo : {$this->code}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.login-code', text: 'mail.login-code-text');
    }
}
