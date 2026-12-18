<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Log;

/** Faux envoi WhatsApp pour le développement : le message est écrit dans storage/logs/laravel.log. */
class LogWhatsAppSender implements WhatsAppSender
{
    public function sendLoginCode(string $phone, string $code): void
    {
        Log::info("[WhatsApp vers {$phone}] Alodo : votre code de connexion est {$code}.");
    }
}
