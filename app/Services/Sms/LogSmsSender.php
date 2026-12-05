<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Faux envoi de SMS pour le développement : le message est écrit dans
 * storage/logs/laravel.log au lieu d'être envoyé. Pour le lire en direct :
 * php artisan pail
 *
 * Quand un fournisseur sera choisi, on écrira une autre classe qui implémente
 * SmsSender, et on changera seulement le branchement dans AppServiceProvider.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("[SMS vers {$phone}] {$message}");
    }
}
