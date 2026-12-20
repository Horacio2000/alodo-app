<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Envoi du code par la WhatsApp Cloud API de Meta (lot 11).
 *
 * Meta n'autorise pas un texte libre pour un premier message : il faut un « modèle » (template)
 * approuvé à l'avance. Pour les codes, Meta propose la catégorie « Authentification » : le texte est
 * fixé par Meta (« {{1}} est votre code de vérification… ») et un bouton « Copier le code ».
 * On envoie donc le code deux fois : dans le texte et dans le bouton.
 *
 * Coût : Meta facture chaque message d'authentification livré (quelques FCFA au Bénin, voir
 * docs/lot-11-explications.md). Avec le code PIN (lot 12), on n'en envoie presque plus.
 */
class CloudWhatsAppSender implements WhatsAppSender
{
    public function sendLoginCode(string $phone, string $code): void
    {
        $config = config('services.whatsapp');

        if (blank($config['token']) || blank($config['phone_number_id'])) {
            throw new WhatsAppUnavailable('WhatsApp n\'est pas configuré (WHATSAPP_TOKEN, WHATSAPP_PHONE_NUMBER_ID).');
        }

        $url = "https://graph.facebook.com/{$config['graph_version']}/{$config['phone_number_id']}/messages";

        try {
            $response = Http::withToken($config['token'])
                ->acceptJson()
                ->timeout(10)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => ltrim($phone, '+'),
                    'type' => 'template',
                    'template' => [
                        'name' => $config['template'],
                        'language' => ['code' => $config['language']],
                        'components' => [
                            ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]],
                            [
                                'type' => 'button',
                                'sub_type' => 'url',
                                'index' => '0',
                                'parameters' => [['type' => 'text', 'text' => $code]],
                            ],
                        ],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new WhatsAppUnavailable('WhatsApp ne répond pas.', previous: $e);
        }

        if ($response->failed()) {
            // On note l'erreur de Meta pour comprendre, mais jamais le code lui-même.
            Log::warning('Échec envoi WhatsApp', ['status' => $response->status(), 'erreur' => $response->json('error.message')]);

            throw new WhatsAppUnavailable('WhatsApp a refusé le message.');
        }
    }
}
