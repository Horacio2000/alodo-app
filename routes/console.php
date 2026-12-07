<?php

use App\Services\Ledger\PenaltyService;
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
