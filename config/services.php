<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // FedaPay (lot 9) : paiement des abonnements. Les clés ne vont QUE dans .env.
    // environment : "sandbox" (mode test, argent fictif) ou "live" (vrai argent).
    'fedapay' => [
        'environment' => env('FEDAPAY_ENVIRONMENT', 'sandbox'),
        'secret_key' => env('FEDAPAY_SECRET_KEY'),
        'webhook_secret' => env('FEDAPAY_WEBHOOK_SECRET'),
    ],

    // WhatsApp Cloud API de Meta (lot 11) : codes de connexion par WhatsApp.
    // Le modèle (template) de type « Authentification » doit être créé et approuvé chez Meta.
    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v23.0'),
        'template' => env('WHATSAPP_LOGIN_TEMPLATE', 'alodo_code_connexion'),
        'language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'fr'),
    ],

    // Notifications push (PWA, lot 11). Clés VAPID créées avec : php artisan alodo:vapid
    // La clé publique est envoyée aux navigateurs ; la clé privée ne quitte jamais le serveur.
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:contact@alodo.bj'),
        // F-3 : les seuls serveurs que le nôtre accepte d'appeler pour une notification. Ce sont ceux
        // des navigateurs (Chrome/Android, Firefox, Safari, Edge). Toute autre adresse est refusée.
        'allowed_hosts' => ['fcm.googleapis.com', 'android.googleapis.com', '.push.services.mozilla.com', '.push.apple.com', '.notify.windows.com'],
    ],

];
