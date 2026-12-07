<?php

use App\Models\User;
use App\Services\Ledger\PenaltyService;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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
