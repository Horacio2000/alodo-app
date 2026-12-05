<?php

namespace Tests\Fakes;

use App\Services\Sms\SmsSender;

/**
 * Faux envoi de SMS pour les tests : il garde les messages en mémoire
 * pour qu'on puisse lire le code reçu.
 */
class FakeSmsSender implements SmsSender
{
    /** @var array<int, array{phone: string, message: string}> */
    public array $sent = [];

    public function send(string $phone, string $message): void
    {
        $this->sent[] = ['phone' => $phone, 'message' => $message];
    }

    /** Le code à 6 chiffres du dernier SMS envoyé. */
    public function lastCode(): ?string
    {
        $last = end($this->sent);

        return $last && preg_match('/\b(\d{6})\b/', $last['message'], $m) ? $m[1] : null;
    }
}
