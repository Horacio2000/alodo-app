<?php

namespace Tests\Fakes;

use App\Services\WhatsApp\WhatsAppSender;
use App\Services\WhatsApp\WhatsAppUnavailable;

/**
 * Faux WhatsApp pour les tests : il garde les codes envoyés en mémoire
 * pour qu'on puisse lire le code reçu. Lot 12 : remplace le faux SMS.
 */
class FakeWhatsAppSender implements WhatsAppSender
{
    /** @var array<int, array{phone: string, code: string}> */
    public array $sent = [];

    /** true = simule une panne de WhatsApp. */
    public bool $broken = false;

    public function sendLoginCode(string $phone, string $code): void
    {
        if ($this->broken) {
            throw new WhatsAppUnavailable('panne');
        }
        $this->sent[] = ['phone' => $phone, 'code' => $code];
    }

    /** Le dernier code envoyé. */
    public function lastCode(): ?string
    {
        return $this->sent ? end($this->sent)['code'] : null;
    }
}
