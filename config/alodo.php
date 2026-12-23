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

    // Codes de connexion envoyés par WhatsApp ou e-mail (specs, section 6 ; NF-12) :
    // 6 chiffres, valables 10 minutes, 5 tentatives au maximum.
    'otp' => [
        'length' => 6,
        'ttl_minutes' => 10,
        'max_attempts' => 5,
        // Limite d'envois de codes pour un même numéro (protection contre les abus).
        'max_sends_per_window' => 3,
        'send_window_minutes' => 10,

        // En local uniquement : afficher aussi le code à l'écran pour tester vite.
        // Ignoré hors de l'environnement "local", même si la valeur vaut true.
        'show_code_in_local' => env('LOGIN_SHOW_CODE_IN_LOCAL', true),
    ],

    // Lot 12 : le code PIN à 6 chiffres, choisi par la personne, pour se connecter sans attendre de message.
    'pin' => [
        'length' => 6,
        // Après 5 erreurs de suite, le compte est bloqué 15 minutes (le code reçu par WhatsApp ou e-mail
        // permet toujours d'entrer et de choisir un nouveau PIN).
        'max_attempts' => 5,
        'lock_minutes' => 15,
    ],

    // Par où part le code de connexion (lot 11). Lot 12 : WhatsApp et e-mail seulement, plus de SMS.
    // Ordre = ordre d'affichage. Retirer "whatsapp" tant que le compte WhatsApp Business n'est pas prêt.
    'login' => [
        'channels' => array_values(array_filter(explode(',', (string) env('LOGIN_CHANNELS', 'whatsapp,email')))),
    ],

    'whatsapp' => [
        // "log" : le message est écrit dans storage/logs/laravel.log (développement).
        // "cloud" : WhatsApp Cloud API de Meta (clés dans config/services.php).
        'driver' => env('WHATSAPP_DRIVER', 'log'),
    ],

    // Notifications dans l'app (cloche) et sur le téléphone (PWA) : gratuites et illimitées.
    'notifications' => [
        // Heure du résumé quotidien envoyé aux présidents et trésoriers.
        'daily_at' => '08:00',
    ],

    // Fichiers envoyés par les utilisateurs (specs, section 4.4).
    // Les images sont converties en WebP et réduites pour rester légères en 3G (NF-03).
    'uploads' => [
        'max_upload_kb' => 5120, // taille maximale du fichier envoyé, avant compression
        // F-2 : largeur et hauteur maximales (en pixels). Un fichier léger peut cacher une image géante,
        // qui saturerait la mémoire au décodage. Laravel lit seulement l'en-tête pour vérifier.
        'max_image_side' => 4000,
        'profile_photo' => ['width' => 256, 'height' => 256, 'max_kb' => 30],
        'banner' => ['width' => 1200, 'height' => 400, 'max_kb' => 150],
        'rules_pdf_max_kb' => 2048,
    ],

    // Abonnement à Alodo (F-21, RM-21) : un abonnement par groupe, payé par Mobile Money
    // sur le compte de la société. Il n'est JAMAIS prélevé sur une cagnotte (RM-28).
    'subscription' => [
        // Prix provisoire, À CONFIRMER : le cahier des charges ne fixe pas encore le tarif.
        'monthly_fcfa' => (int) env('SUBSCRIPTION_MONTHLY_FCFA', 2000),
        'durations' => [1, 3, 12], // durées proposées, en mois
        'alert_days' => 7, // le président est prévenu 7 jours avant la fin
        // Nombre de membres actifs autorisés sans abonnement. null = pas de limite (tant que l'offre n'est pas décidée).
        'free_max_members' => filled(env('SUBSCRIPTION_FREE_MAX_MEMBERS')) ? (int) env('SUBSCRIPTION_FREE_MAX_MEMBERS') : null,
        // "simulation" : paiement simulé, pour le développement uniquement (refusé en production).
        // "fedapay" : paiement par FedaPay (clés dans config/services.php, lot 9).
        // "manuel" : pas de paiement en ligne, l'administrateur active les abonnements dans /admin.
        'gateway' => env('PAYMENT_GATEWAY', 'simulation'),
    ],

    // Sauvegardes de la base (NF-09) : une par nuit, gardées 30 jours.
    'backup' => [
        'path' => env('BACKUP_PATH', storage_path('app/backups')),
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),
        // Chemin de pg_dump si le serveur ne le trouve pas tout seul (ex. /usr/lib/postgresql/16/bin/pg_dump).
        'pg_dump' => env('BACKUP_PG_DUMP', 'pg_dump'),
    ],

    // Site vitrine (lot 10). Les valeurs vides gardent les crochets [..] visibles dans les pages.
    'site' => [
        // Numéro WhatsApp d'Alodo, en chiffres avec l'indicatif (ex. 22990000000). Vide : wa.me sans destinataire.
        'whatsapp' => preg_replace("/\D/", '', (string) env('SITE_WHATSAPP', '')),
        'whatsapp_message' => "Bonjour Alodo, je gère une tontine et j'ai une question.",
        // Places « membre fondateur » restantes. null = compteur caché (on ne l'affiche que s'il est réel).
        'founder_places_left' => filled(env('SITE_FOUNDER_PLACES_LEFT')) ? (int) env('SITE_FOUNDER_PLACES_LEFT') : null,
        'founder_places_total' => 30,
        // Réseaux sociaux du pied de page : affichés seulement si l'adresse est remplie.
        'facebook' => env('SITE_FACEBOOK_URL'),
        'tiktok' => env('SITE_TIKTOK_URL'),
        // Mesure d'audience légère (ex. Plausible ou Umami) : adresse du script. Vide = aucune mesure.
        'analytics_src' => env('SITE_ANALYTICS_SRC'),
        'analytics_domain' => env('SITE_ANALYTICS_DOMAIN'),
        // Langues du site : le fon a sa structure (/fon/...) mais pas encore ses traductions.
        'locales' => ['fr', 'fon'],
    ],

];
