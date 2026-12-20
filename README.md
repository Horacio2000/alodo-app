# Alodo

Plateforme de gestion de tontines et d'associations au Bénin.

Ce dépôt contient l'**application** (Laravel). Le site vitrine sera un projet Astro séparé, créé plus tard.

## Stack technique

D'après les spécifications techniques v1.3 (section 2) :

| Couche | Technologie | État |
| --- | --- | --- |
| Langage et framework | PHP 8.3, Laravel 13 | installé (les specs v1.3 indiquent encore Laravel 12, à mettre à jour) |
| Interface | Blade, Livewire 3 | Blade en place ; Livewire à ajouter quand un écran en aura besoin |
| Interactions locales | Alpine.js | à ajouter (avec Livewire) |
| Styles | Tailwind CSS 4 | en place (couleurs de la charte dans `resources/css/app.css`) |
| Base de données | PostgreSQL 16 | installé (les tests utilisent SQLite en mémoire) |
| Tests | Pest | à ajouter (PHPUnit pour l'instant) |
| PDF | laravel-dompdf | plus tard (lot 5) |
| PWA | manifeste + service worker (Workbox) | plus tard (lot 6) |

## Prérequis sur le PC

- PHP 8.3 avec les extensions `pdo_pgsql` et `pgsql` activées (pour PostgreSQL)
- Composer 2
- Node.js 20 ou plus, et npm
- Git
- PostgreSQL 16

Si le port 5432 est déjà pris (par exemple par un conteneur Docker d'un autre projet), PostgreSQL s'installe sur le port 5433 : mettre alors `DB_PORT=5433` dans `.env`. Le mot de passe va **uniquement** dans `.env`, jamais dans `.env.example` (ce fichier est envoyé sur GitHub).

## Architecture et conventions

**Une seule application Laravel** (monolithe, specs section 3) : les écrans et la logique métier vivent dans le même projet, déployé sur un seul serveur. Le site vitrine sera un projet séparé (`alodo-site`, Astro). Pas d'API séparée pour l'instant : elle ne deviendra utile que pour une application mobile native ou des partenaires.

| Dossier | Rôle |
| --- | --- |
| `routes/web.php` | les écrans d'Alodo (pages HTML rendues par le serveur, Blade et Livewire) |
| `routes/api.php` | uniquement les **webhooks** : appels entrants de services externes, préfixe `/api` |
| `app/Http/Controllers` | contrôleurs **courts** : lire la requête, appeler un service, renvoyer la réponse |
| `app/Services` | toute la **logique métier**, rangée par domaine (`Commission`, `Payments`, `WhatsApp`…) |
| `app/Support` | petits outils transverses (par exemple `Fcfa::format()`) |
| `config/alodo.php` | réglages propres à Alodo (monnaie, téléphone) |

Conventions :

1. **La logique métier va dans un service, pas dans un contrôleur.** Calcul des tours, commission, pénalités, soldes : chacun a sa classe dans `app/Services`. On peut ainsi la tester seule et la réutiliser plus tard (écran, PDF, API).
2. **Les services de calcul sont « purs »** quand c'est possible : ils reçoivent des valeurs et renvoient un résultat, sans lire ni écrire en base. Exemple : `CommissionCalculator`.
3. **Chaque service externe passe par une interface** (`PaymentGateway`, `WhatsAppSender`) : changer de fournisseur ne touche qu'une classe.
4. **Montants en FCFA = entiers.** Jamais de `float`, y compris dans les divisions (utiliser `intdiv`).
5. **Aucune suppression d'opération financière** : une erreur se corrige par une opération d'annulation (specs section 4.1).
6. **Chaque règle métier a son test** (`php artisan test`).

Webhooks en place (squelettes qui répondent `501 Not Implemented`) :

| Route | Usage | Prévu en |
| --- | --- | --- |
| `POST /api/webhooks/mobile-money/{fedapay\|kkiapay}` | résultat d'un paiement Mobile Money | V2 |
| `GET` et `POST /api/webhooks/whatsapp` | API WhatsApp Business (au MVP : liens wa.me) | V3 |

## Installer le projet (première fois)

```powershell
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
npm run build
```

`storage:link` rend visibles les photos de profil et les bannières (dossier `storage/app/public`).

## Lancer l'application en local

```powershell
composer run dev
```

Cette commande démarre en même temps le serveur PHP, la file d'attente et Vite (CSS/JS). Les logs ne sont pas affichés ici : l'outil Laravel Pail demande l'extension PHP `pcntl`, qui n'existe pas sous Windows. Pour les suivre, ouvrir un second terminal et lancer `Get-Content storage\logs\laravel.log -Wait -Tail 20`. L'application est ensuite visible sur http://localhost:8000.

## Connexion en local (code PIN, ou code reçu par WhatsApp ou e-mail)

Depuis le lot 12, on se connecte au quotidien avec son **numéro + un code PIN à 6 chiffres**. Le code reçu par WhatsApp ou par e-mail (lot 11) sert seulement à la première connexion et quand on a oublié son PIN. Il n’y a plus de SMS. La liste des moyens de recevoir un code se règle avec `LOGIN_CHANNELS` dans `.env`.

Compte de démo (après `php artisan migrate:fresh --seed`, en local uniquement) : numéro `01 97 00 00 01`, code PIN `135790`.

Rien n’est vraiment envoyé en développement (`WHATSAPP_DRIVER=log`, `MAIL_MAILER=log`) : le message est écrit dans `storage/logs/laravel.log` (à suivre en direct dans un second terminal PowerShell avec `Get-Content storage\logs\laravel.log -Wait -Tail 20`). En environnement `local`, le code s’affiche aussi en haut de l’écran de vérification.

1. Aller sur http://localhost:8000/inscription
2. Saisir un nom et un numéro béninois à 10 chiffres (par exemple `01 97 00 00 02`)
3. Recopier le code affiché
4. Choisir son code PIN (6 chiffres, pas de suite comme `123456`)

Pour l’e-mail, le lien magique se trouve aussi dans `storage/logs/laravel.log`.

## Notifications push en local

Les notifications sur le téléphone ont besoin de clés VAPID, à créer une seule fois puis à copier dans `.env` :

```powershell
php artisan alodo:vapid
```

Sous Windows, si la commande dit qu’OpenSSL n’a pas pu créer la clé, indiquer le fichier de configuration fourni avec PHP, puis relancer :

```powershell
$env:OPENSSL_CONF = "C:\chemin\vers\php\extras\ssl\openssl.cnf"
```

Sans clés, la cloche marche quand même ; seul le bouton « Activer les notifications » est caché.

## Ce qui existe déjà

| Écran | Adresse | Exigences |
| --- | --- | --- |
| Inscription, connexion par code WhatsApp ou e-mail (lien magique) | `/inscription`, `/connexion/code`, `/verification` | F-01, F-02, NF-12, lot 11 |
| Connexion par code PIN à 6 chiffres, PIN oublié, changement du PIN | `/connexion`, `/profil/code-pin` | F-01, F-02, NF-12, lot 12 |
| Profil (nom, photo) | `/profil` | F-27 |
| Tableau de bord (mes groupes et mon rôle, mes Mutuelles) | `/tableau-de-bord` | F-23 (début) |
| Créer et gérer une Mutuelle | `/mutuelles/nouvelle`, `/mutuelles/{id}` | F-26, RM-29 à RM-33 |
| Page publique d’une Mutuelle | `/m/{slug}` | RM-32 |
| Créer un groupe, le rattacher à une Mutuelle | `/groupes/nouveau`, `/groupes/{id}` | F-03 (simple), RM-17 à RM-19, RM-30 |
| Membres : ajout, mains, rôle, désactivation, lien WhatsApp | `/groupes/{id}/membres/...` | F-05, F-06, US-02 |
| Ordre des tours (tirage ou manuel) et calendrier | `/groupes/{id}/tours` | F-07, RM-05, RM-07 |
| Encaisser une cotisation (complète, partielle, avance), reçu WhatsApp, annulation | `/groupes/{id}/cotisations/nouvelle` | F-09 à F-11, F-17, RM-01 à RM-04 |
| Espace membre par lien personnel | `/a/{jeton}` | F-16, US-05 |
| Rappels WhatsApp (individuel et groupe) | `/groupes/{id}/rappels` | F-18, lots 11 et 12 |
| Notifications (cloche et push PWA) | `/notifications` | F-21, lot 11 |

## Lancer les tests

```powershell
php artisan test
```

## Configuration de base

- Langue : français (`APP_LOCALE=fr`)
- Fuseau horaire : `Africa/Porto-Novo` (UTC+1, pas d'heure d'été)
- Monnaie : FCFA (code XOF), sans centimes. Réglages dans `config/alodo.php`.
- Formatage d'un montant : `App\Support\Fcfa::format(60000)` donne `60 000 FCFA`.

Règle importante (specs, section 4.1) : un montant est toujours un **entier**, jamais un nombre à virgule.

## Charte graphique (à reprendre)

- Rouge : `#D94535`
- Encre : `#1E252C`
- Polices : Outfit (titres) et Inter (texte)
- Animation de chargement « Le tour » : maquette `maquette-site/chargement-le-tour.html` dans les fichiers du projet, à intégrer plus tard.

## Documentation

Les documents de référence sont sur le Drive « Alodo - Documentation » (dossier `docs-pro`) :
1. Présentation, 2. Cahier des charges, 3. Spécifications techniques (v1.4).
