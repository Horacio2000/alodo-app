<?php

/*
|--------------------------------------------------------------------------
| Configuration propre à Alodo
|--------------------------------------------------------------------------
|
| On lit ces valeurs partout dans l'application avec config('alodo.xxx'),
| par exemple config('alodo.currency.symbol') renvoie "FCFA".
|
*/

return [

    // Monnaie : franc CFA de l'Afrique de l'Ouest (code ISO 4217 : XOF).
    // Le FCFA n'a pas de centimes : tous les montants sont des entiers
    // (règle des specs, section 4.1 : jamais de nombres à virgule).
    'currency' => [
        'code' => 'XOF',
        'symbol' => 'FCFA',
        'decimals' => 0,
        'thousands_separator' => ' ', // 60 000 FCFA
    ],

    // Téléphone : numéros béninois à 10 chiffres (préfixe 01),
    // stockés au format international +2290XXXXXXXXX (specs, section 8).
    'phone' => [
        'country' => 'BJ',
        'prefix' => '+229',
    ],

    // Codes de connexion envoyés par SMS (specs, section 6 ; NF-12) :
    // 6 chiffres, valables 10 minutes, 5 tentatives au maximum.
    'otp' => [
        'length' => 6,
        'ttl_minutes' => 10,
        'max_attempts' => 5,
        // Limite d'envois de codes pour un même numéro (protection contre les abus).
        'max_sends_per_window' => 3,
        'send_window_minutes' => 10,
    ],

    'sms' => [
        // "log" : le SMS est écrit dans storage/logs/laravel.log (développement).
        // Un vrai fournisseur (Africa's Talking...) sera ajouté plus tard.
        'driver' => env('SMS_DRIVER', 'log'),

        // En local uniquement : afficher aussi le code à l'écran pour tester vite.
        // Ignoré hors de l'environnement "local", même si la valeur vaut true.
        'show_code_in_local' => env('SMS_SHOW_CODE_IN_LOCAL', true),
    ],

    // Fichiers envoyés par les utilisateurs (specs, section 4.4).
    // Les images sont converties en WebP et réduites pour rester légères en 3G (NF-03).
    'uploads' => [
        'max_upload_kb' => 5120, // taille maximale du fichier envoyé, avant compression
        'profile_photo' => ['width' => 256, 'height' => 256, 'max_kb' => 30],
        'banner' => ['width' => 1200, 'height' => 400, 'max_kb' => 150],
        'rules_pdf_max_kb' => 2048,
    ],

];
