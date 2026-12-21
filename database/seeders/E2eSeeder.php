<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Auth\PinService;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Données des tests dans le navigateur (tests/e2e, Playwright).
 *
 * Reprend la démo (DatabaseSeeder) et donne un code PIN de TEST à Afi (présidente et administratrice),
 * pour que Playwright puisse se connecter. Ce PIN n'existe que dans la base jetable des tests :
 * le seeder refuse de tourner en production.
 *
 *   php artisan db:seed --class=E2eSeeder
 */
class E2eSeeder extends Seeder
{
    /** Repris dans tests/e2e/helpers.js. Une valeur de test, pas un secret. */
    public const PIN = '135790';

    public const PHONE = '+2290197000001';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('E2eSeeder est réservé aux tests.');
        }

        $this->call(DatabaseSeeder::class);
        app(PinService::class)->set(User::where('phone', self::PHONE)->firstOrFail(), self::PIN);
    }
}
