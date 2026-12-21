# Tests dans le navigateur (Playwright + axe)

Ils vérifient ce que PHPUnit ne peut pas voir : la mise en page sur téléphone et l'accessibilité
(axe-core échoue sur toute violation grave ou critique). La CI GitHub les lance à chaque push (job « navigateur »).

## En local, sans toucher à PostgreSQL

1. Une base SQLite jetable, avec la démo et un PIN de test (135790, uniquement dans cette base) :

```bash
touch /tmp/e2e.sqlite
DB_CONNECTION=sqlite DB_DATABASE=/tmp/e2e.sqlite php artisan migrate --seed --seeder=E2eSeeder --force
```

2. Un serveur sur cette base (pas `php artisan serve`, qui relit le .env et donc PostgreSQL), depuis `public/` :

```bash
DB_CONNECTION=sqlite DB_DATABASE=/tmp/e2e.sqlite MAIL_MAILER=log WHATSAPP_DRIVER=log \
  php -S 127.0.0.1:8766 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

3. Les tests, avec le Chrome installé sur l'ordinateur :

```bash
E2E_URL=http://127.0.0.1:8766 E2E_CHANNEL=chrome npm run test:e2e
```
