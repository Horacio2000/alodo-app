<?php

namespace App\Services\Backups;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Sauvegarde quotidienne de la base de données (NF-09 : chaque jour, gardée 30 jours).
 *
 * - PostgreSQL (production) : on appelle pg_dump, l'outil officiel de PostgreSQL.
 *   Le format "custom" (-Fc) est compressé et se restaure avec pg_restore.
 * - SQLite (essais sur le PC) : on copie simplement le fichier.
 *
 * Les fichiers vont dans storage/app/backups (dossier jamais servi sur le web).
 * Attention : une sauvegarde sur le même serveur ne protège pas d'une panne du serveur.
 * Le guide de déploiement explique comment en envoyer une copie ailleurs chaque nuit.
 */
class DatabaseBackup
{
    public function directory(): string
    {
        return config('alodo.backup.path');
    }

    /** Crée une sauvegarde et renvoie le chemin du fichier. */
    public function create(?CarbonImmutable $now = null): string
    {
        $now ??= CarbonImmutable::now();
        $connection = config('database.default');
        $db = config("database.connections.$connection");
        File::ensureDirectoryExists($this->directory());

        $name = 'alodo-'.$now->format('Y-m-d-His');

        $path = match ($db['driver']) {
            'pgsql' => $this->dumpPostgres($db, $this->directory()."/$name.dump"),
            'sqlite' => $this->copySqlite($db, $this->directory()."/$name.sqlite"),
            default => throw new RuntimeException("Sauvegarde non prévue pour la base « {$db['driver']} »."),
        };

        if (! is_file($path) || filesize($path) === 0) {
            throw new RuntimeException('La sauvegarde est vide : vérifiez la connexion à la base.');
        }

        return $path;
    }

    /**
     * Supprime les sauvegardes plus vieilles que $days jours (NF-09 : 30 jours).
     *
     * @return list<string> les fichiers supprimés
     */
    public function prune(int $days, ?CarbonImmutable $now = null): array
    {
        $limit = ($now ?? CarbonImmutable::now())->subDays($days)->getTimestamp();
        $deleted = [];

        foreach ($this->all() as $file) {
            if (filemtime($file) < $limit) {
                File::delete($file);
                $deleted[] = $file;
            }
        }

        return $deleted;
    }

    /** @return list<string> les sauvegardes, de la plus ancienne à la plus récente */
    public function all(): array
    {
        $files = glob($this->directory().'/alodo-*.{dump,sqlite}', GLOB_BRACE) ?: [];
        sort($files);

        return $files;
    }

    /**
     * Vérifie qu'une sauvegarde PostgreSQL est lisible (pg_restore --list lit tout le sommaire).
     * Ce n'est pas une vraie restauration : le guide décrit le test complet à faire chaque mois.
     */
    public function verify(string $path): void
    {
        if (str_ends_with($path, '.dump')) {
            $result = Process::timeout(300)->run(['pg_restore', '--list', $path]);
            if ($result->failed() || ! str_contains($result->output(), 'TABLE DATA public operations')) {
                throw new RuntimeException('Sauvegarde illisible ou incomplète : '.trim($result->errorOutput()));
            }

            return;
        }

        // SQLite : la base doit s'ouvrir et contenir la table du journal.
        $pdo = new \PDO('sqlite:'.$path);
        if ($pdo->query("SELECT name FROM sqlite_master WHERE name = 'operations'")->fetchColumn() !== 'operations') {
            throw new RuntimeException('Sauvegarde incomplète : la table operations est absente.');
        }
    }

    private function dumpPostgres(array $db, string $path): string
    {
        // Le mot de passe passe par la variable PGPASSWORD : il n'apparaît jamais dans la liste des processus.
        $result = Process::timeout(1800)
            ->env(['PGPASSWORD' => (string) ($db['password'] ?? '')])
            ->run([
                config('alodo.backup.pg_dump'),
                '--format=custom',
                '--no-owner',
                '--host='.$db['host'],
                '--port='.$db['port'],
                '--username='.$db['username'],
                '--file='.$path,
                $db['database'],
            ]);

        if ($result->failed()) {
            File::delete($path);
            throw new RuntimeException('pg_dump a échoué : '.trim($result->errorOutput()));
        }

        return $path;
    }

    private function copySqlite(array $db, string $path): string
    {
        if ($db['database'] === ':memory:' || ! is_file($db['database'])) {
            throw new RuntimeException('Base SQLite introuvable : '.$db['database']);
        }
        File::copy($db['database'], $path);

        return $path;
    }
}
