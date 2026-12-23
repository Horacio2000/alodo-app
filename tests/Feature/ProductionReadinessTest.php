<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use App\Services\Backups\DatabaseBackup;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/** Préparation de la production : sauvegardes (NF-09) et sécurité (NF-10, NF-12). */
class ProductionReadinessTest extends TestCase
{
    // Pas de RefreshDatabase ici : ces tests changent de connexion (pgsql, fichier SQLite)
    // et n'ont pas besoin des tables de l'application.

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('framework/testing/backups');
        File::deleteDirectory($this->dir);
        config(['alodo.backup.path' => $this->dir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_sauvegarde_postgres_avec_pg_dump_sans_mot_de_passe_visible(): void
    {
        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql' => ['driver' => 'pgsql', 'host' => '127.0.0.1', 'port' => 5432, 'database' => 'alodo', 'username' => 'alodo', 'password' => 'secret'],
        ]);
        // On ne lance pas le vrai pg_dump : on vérifie la commande, et on simule le fichier qu'il écrirait.
        Process::fake(function (PendingProcess $process) {
            $file = collect($process->command)->first(fn ($arg) => str_starts_with($arg, '--file='));
            file_put_contents(substr($file, 7), 'PGDMP');

            return Process::result();
        });

        $path = app(DatabaseBackup::class)->create();

        $this->assertStringEndsWith('.dump', $path);
        Process::assertRan(function (PendingProcess $process) {
            return $process->command[0] === 'pg_dump'
                && in_array('--format=custom', $process->command, true)
                && end($process->command) === 'alodo'
                && ! in_array('secret', $process->command, true) // jamais dans la ligne de commande
                && $process->environment['PGPASSWORD'] === 'secret';
        });
    }

    public function test_un_echec_de_pg_dump_est_signale_et_ne_laisse_pas_de_fichier(): void
    {
        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql' => ['driver' => 'pgsql', 'host' => '127.0.0.1', 'port' => 5432, 'database' => 'alodo', 'username' => 'alodo', 'password' => 'x'],
        ]);
        Process::fake(fn () => Process::result(errorOutput: 'connection refused', exitCode: 1));

        $this->artisan('alodo:sauvegarde')->expectsOutputToContain('connection refused')->assertExitCode(1);
        $this->assertSame([], app(DatabaseBackup::class)->all());
    }

    public function test_sauvegarde_sqlite_verification_et_suppression_apres_30_jours(): void
    {
        // Une vraie petite base SQLite sur disque, avec la table du journal.
        File::ensureDirectoryExists($this->dir);
        $db = $this->dir.'/source.sqlite';
        (new \PDO('sqlite:'.$db))->exec('CREATE TABLE operations (id INTEGER)');
        config(['database.default' => 'testfile', 'database.connections.testfile' => ['driver' => 'sqlite', 'database' => $db]]);

        $backups = app(DatabaseBackup::class);
        $old = $this->dir.'/alodo-2026-01-01-020000.sqlite';
        File::put($old, 'ancienne');
        touch($old, now()->subDays(31)->getTimestamp());

        $this->artisan('alodo:sauvegarde --verifier')
            ->expectsOutputToContain('Sauvegarde créée')
            ->expectsOutputToContain('1 ancienne(s) sauvegarde(s) supprimée(s).')
            ->assertExitCode(0);

        $this->assertFileDoesNotExist($old);
        $this->assertCount(1, $backups->all());
    }

    public function test_la_sauvegarde_est_planifiee_chaque_nuit(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('alodo:sauvegarde --verifier')->assertExitCode(0);
    }

    public function test_en_tetes_de_securite_sur_chaque_page(): void
    {
        $this->get('/connexion')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security'); // seulement en production
    }

    public function test_en_production_hsts_et_liens_en_https(): void
    {
        $this->app['env'] = 'production';
        $this->app->getProvider(AppServiceProvider::class)->boot();

        $this->get('/up')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $this->assertStringStartsWith('https://', route('login'));
    }

    public function test_le_modele_de_production_ne_contient_aucun_secret(): void
    {
        // Sous Windows, Git peut ajouter des fins de ligne Windows (CR LF) : on les retire avant de vérifier.
        $env = str_replace(chr(13), '', file_get_contents(base_path('.env.production.example')));

        $this->assertMatchesRegularExpression('/^APP_KEY=$/m', $env);
        $this->assertMatchesRegularExpression('/^DB_PASSWORD=$/m', $env);
        $this->assertMatchesRegularExpression('/^FEDAPAY_SECRET_KEY=$/m', $env);
        $this->assertMatchesRegularExpression('/^FEDAPAY_WEBHOOK_SECRET=$/m', $env);
        // Lot 11 : clés WhatsApp, VAPID et mot de passe e-mail vides.
        $this->assertMatchesRegularExpression('/^WHATSAPP_TOKEN=$/m', $env);
        $this->assertMatchesRegularExpression('/^VAPID_PRIVATE_KEY=$/m', $env);
        $this->assertMatchesRegularExpression('/^MAIL_PASSWORD=$/m', $env);
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $env);
        $this->assertMatchesRegularExpression('/^SESSION_SECURE_COOKIE=true$/m', $env);
    }

    public function test_la_limite_gratuite_annoncee_sur_le_site_est_reglee_en_production(): void
    {
        // Le site (page Tarifs) annonce « Gratuit jusqu'à 15 membres » : la production doit appliquer cette limite.
        $env = str_replace(chr(13), '', file_get_contents(base_path('.env.production.example')));
        $this->assertMatchesRegularExpression('/^SUBSCRIPTION_FREE_MAX_MEMBERS=15$/m', $env);
        $this->assertStringContainsString("Jusqu'à 15 membres actifs", file_get_contents(resource_path('views/site/tarifs.blade.php')));
    }
}
