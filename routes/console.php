<?php

use App\Models\User;
use App\Services\Backups\DatabaseBackup;
use App\Services\Ledger\PenaltyService;
use App\Services\Notifications\DailyNotifications;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Minishlink\WebPush\VAPID;

/*
| Calcul nocturne des pénalités (F-12, specs section 3).
| À la main :   php artisan alodo:penalites
| Pour une date : php artisan alodo:penalites --date=2027-01-15
*/
Artisan::command('alodo:penalites {--date= : Date du calcul (AAAA-MM-JJ), aujourd\'hui par défaut}', function (PenaltyService $penalties) {
    $date = $this->option('date') ? CarbonImmutable::parse($this->option('date')) : null;
    $count = $penalties->applyAutomatic($date);
    $this->info($count.' pénalité(s) appliquée(s).');
})->purpose('Applique les pénalités de retard dont le délai de grâce est dépassé');

// Le planificateur Laravel lance la commande chaque nuit à 1 h (heure du serveur).
// En production, une seule tâche cron suffit : * * * * * php artisan schedule:run
Schedule::command('alodo:penalites')->dailyAt('01:00')->withoutOverlapping();

/*
| Nommer un administrateur de la plateforme (F-22). Il n'y a volontairement pas de bouton pour ça :
| seule une personne qui a accès au serveur peut le faire.
|   php artisan alodo:admin 0197000001
|   php artisan alodo:admin 0197000001 --retirer
*/
Artisan::command('alodo:admin {phone : Numéro du compte} {--retirer : Retirer le rôle au lieu de le donner}', function () {
    $user = User::where('phone', Phone::normalize($this->argument('phone')))->first();
    if (! $user) {
        $this->error('Aucun compte avec ce numéro.');

        return 1;
    }

    $user->forceFill(['is_admin' => ! $this->option('retirer')])->save();
    $this->info($user->name.($user->is_admin ? ' est maintenant administrateur.' : " n'est plus administrateur."));
})->purpose("Donne ou retire le rôle d'administrateur de la plateforme");

/*
| Sauvegarde de la base (NF-09). Chaque nuit à 2 h, puis suppression des sauvegardes de plus de 30 jours.
|   php artisan alodo:sauvegarde              crée une sauvegarde maintenant
|   php artisan alodo:sauvegarde --verifier   vérifie aussi que le fichier se relit
*/
Artisan::command('alodo:sauvegarde {--verifier : Relire la sauvegarde pour vérifier si elle est complète}', function (DatabaseBackup $backups) {
    try {
        $path = $backups->create();
        if ($this->option('verifier')) {
            $backups->verify($path);
        }
    } catch (RuntimeException $e) {
        // Un message d'erreur clair dans les logs : la supervision (NF-08) peut alerter.
        logger()->error('Sauvegarde échouée', ['erreur' => $e->getMessage()]);
        $this->error($e->getMessage());

        return 1;
    }

    $deleted = $backups->prune(config('alodo.backup.keep_days'));
    $this->info('Sauvegarde créée : '.basename($path).' ('.round(filesize($path) / 1024).' Ko).');
    $this->line(count($deleted).' ancienne(s) sauvegarde(s) supprimée(s).');
})->purpose('Sauvegarde la base de données et supprime les sauvegardes trop anciennes');

Schedule::command('alodo:sauvegarde --verifier')->dailyAt('02:00')->withoutOverlapping();

/*
| Lot 11 : notifications du matin (retards, fin d'abonnement), dans l'app et sur le téléphone.
|   php artisan alodo:notifications
*/
Artisan::command('alodo:notifications', function (DailyNotifications $notifications) {
    $this->info($notifications->send().' notification(s) envoyée(s).');
})->purpose('Envoie les notifications du matin aux présidents et trésoriers');

Schedule::command('alodo:notifications')->dailyAt(config('alodo.notifications.daily_at'))->withoutOverlapping();

/*
| Lot 11 : créer les clés VAPID des notifications push. Une seule fois, puis les copier dans .env.
| Changer de clés plus tard oblige chaque téléphone à réactiver les notifications.
|   php artisan alodo:vapid
*/
Artisan::command('alodo:vapid', function () {
    try {
        $keys = VAPID::createVapidKeys();
    } catch (Throwable $e) {
        // Sous Windows, PHP ne trouve pas toujours son fichier de configuration OpenSSL.
        $this->error('OpenSSL n\'a pas pu créer la clé : '.$e->getMessage());
        // On cherche le fichier fourni avec PHP, pour donner la commande exacte à copier.
        $cnf = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
        $this->line('Sous Windows, indiquez le fichier openssl.cnf fourni avec PHP, puis relancez :');
        $this->line(is_file($cnf)
            ? '  $env:OPENSSL_CONF = "'.$cnf.'"'
            : '  $env:OPENSSL_CONF = "C:\\chemin\\vers\\php\\extras\\ssl\\openssl.cnf"');
        $this->line('  php artisan alodo:vapid');

        return 1;
    }
    $this->line('Copiez ces deux lignes dans votre fichier .env (jamais dans .env.example) :');
    $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
    $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
})->purpose('Crée les clés des notifications push (VAPID)');

// Vérifier la configuration e-mail (MAIL_* dans .env) : envoie un message de test.
// Exemple : php artisan alodo:test-email moi@exemple.com
Artisan::command('alodo:test-email {adresse : Adresse qui recevra le message de test}', function () {
    $to = $this->argument('adresse');

    if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $this->error("« {$to} » n'est pas une adresse e-mail valide.");

        return 1;
    }

    $mailer = config('mail.default');
    if ($mailer === 'log') {
        $this->warn('MAIL_MAILER=log : rien ne part vraiment, le message est écrit dans storage/logs/laravel.log.');
    }

    try {
        Mail::raw(
            "Bonjour,\n\nCe message confirme qu'Alodo peut envoyer des e-mails.\n\nL'équipe Alodo",
            fn ($message) => $message->to($to)->subject('Alodo : test d\'envoi d\'e-mail'),
        );
    } catch (Throwable $e) {
        // Les erreurs SMTP les plus courantes : mauvais identifiant ou clé, port bloqué, expéditeur non validé.
        $this->error('Échec de l\'envoi : '.$e->getMessage());
        $this->line('Vérifiez MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD et que MAIL_FROM_ADDRESS est validée chez le service d\'envoi,');
        $this->line('puis lancez « php artisan config:clear » si la configuration est en cache.');

        return 1;
    }

    $this->info("Message envoyé à {$to} par « {$mailer} », depuis ".config('mail.from.address').'. Pensez à regarder les spams.');

    return 0;
})->purpose('Envoyer un e-mail de test pour vérifier la configuration');
