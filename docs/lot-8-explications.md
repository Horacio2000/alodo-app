# Lot 8 expliqué : préparer la mise en production

Le code d'Alodo est complet pour le pilote. Ce lot prépare le passage d'un PC à un vrai serveur. Il couvre :

| Exigence | Ce que c'est |
|---|---|
| **NF-09** | Sauvegarde quotidienne, gardée 30 jours, restauration testée chaque mois |
| **NF-10, NF-12** | HTTPS partout, cookies sécurisés, en-têtes de sécurité |
| **NF-08** | Surveillance de la disponibilité (le guide l'explique) |
| Lot 1 des specs | « Déploiement sur le VPS » : le guide pas à pas et les scripts |
| Tests sur GitHub | Les tests ratés s'affichent maintenant directement sur la PR |

Le guide pour installer le serveur est dans `docs/deploiement-vps.md`. Ce document-ci explique le code.

## 1. Les tests automatiques sur GitHub

### 1.1 Ce qui s'est passé

Après la fusion du lot 7, GitHub a marqué les tests en **échec** (croix rouge) sur `main`. Pourtant, ils passaient sur ton PC, et je les ai relancés sous Linux dans Docker (comme GitHub) : 184 réussis. Je n'ai pas pu lire la raison exacte, car les journaux de GitHub ne s'ouvrent qu'avec un compte connecté. Le lancement suivant, sur ce lot, est **vert**. L'échec était donc probablement passager, mais je ne peux pas le prouver.

### 1.2 Ce que j'ai changé : `.github/workflows/tests.yml` et `.github/scripts/junit-annotations.php`

- `php artisan test --log-junit junit.xml` écrit un rapport des tests au format **JUnit** (un format XML standard que beaucoup d'outils savent lire).
- Si un test rate, le petit script `junit-annotations.php` lit ce rapport et écrit chaque échec sous la forme `::error file=...,line=...::message`. GitHub transforme ces lignes en **annotations** : le test raté et son message s'affichent directement sur la page de la PR, au bon fichier et à la bonne ligne. Plus besoin de fouiller dans les journaux.
- Les tests se lancent maintenant à chaque `push`, sur **toutes les branches**. Tu vois donc le résultat dès que je pousse une branche, avant même d'ouvrir la PR.

## 2. Les sauvegardes (NF-09)

### 2.1 Le service : `app/Services/Backups/DatabaseBackup.php`

- `create()` fait la sauvegarde :
  - avec **PostgreSQL** (production), il appelle `pg_dump`, l'outil officiel. Le format `--format=custom` est compressé et se restaure avec `pg_restore` ;
  - avec **SQLite** (essais), il copie simplement le fichier.
- Le mot de passe de la base est passé par la variable d'environnement `PGPASSWORD`, **jamais** dans la ligne de commande. Pourquoi ? Sur un serveur Linux, n'importe quel utilisateur peut voir la liste des programmes en cours **avec leurs arguments** (`ps aux`). Un mot de passe en argument serait visible. Un test vérifie ce point.
- On lance `pg_dump` avec la façade `Process` de Laravel. Avantage pour les tests : `Process::fake()` remplace le vrai programme. On vérifie la commande exacte sans avoir besoin de PostgreSQL.
- `verify()` relit la sauvegarde. Pour PostgreSQL, `pg_restore --list` lit tout le sommaire et on vérifie que les données de la table `operations` (le journal) sont dedans. Ce n'est pas une vraie restauration : le guide décrit le test complet à faire chaque mois.
- `prune(30)` efface les sauvegardes de plus de 30 jours.
- Si quelque chose échoue, une `RuntimeException` porte un message clair, et un fichier vide ou à moitié écrit est supprimé.

### 2.2 La commande et le planificateur : `routes/console.php`

```
php artisan alodo:sauvegarde              # sauvegarde maintenant
php artisan alodo:sauvegarde --verifier   # et vérifie qu'elle se relit
```

Le planificateur la lance **chaque nuit à 2 h**, une heure après le calcul des pénalités. En cas d'échec, la commande écrit une erreur dans les logs et renvoie le code 1. Les réglages sont dans `config/alodo.php` (bloc `backup` : dossier, nombre de jours, chemin de `pg_dump`).

Le script de déploiement fait aussi une sauvegarde **avant chaque migration**. Si une migration abîme quelque chose, on a l'état juste d'avant.

### 2.3 Une copie hors du serveur : `deploy/backup-offsite.sh`

Une sauvegarde qui reste sur le serveur disparaît avec lui (panne, piratage, erreur de l'hébergeur). Ce script utilise `rclone` pour envoyer chaque nuit les sauvegardes vers un stockage objet ailleurs. Le guide explique comment le configurer.

## 3. La sécurité de production (NF-10, NF-12)

### 3.1 Les en-têtes de sécurité : `app/Http/Middleware/SecurityHeaders.php`

Un middleware ajoute à **chaque réponse** des consignes pour le navigateur. Elles sont toutes expliquées en commentaire dans le fichier. Les deux plus importantes pour Alodo :
- `Referrer-Policy` : quand un membre clique sur un lien WhatsApp depuis son espace personnel `/a/{jeton}`, WhatsApp ne reçoit **pas** l'adresse complète. Sinon, le jeton secret du membre partirait chez un autre site ;
- `Strict-Transport-Security` (HSTS), en production seulement : une fois que le navigateur a vu Alodo en HTTPS, il refuse ensuite d'utiliser HTTP pendant un an. Sur un Wi-Fi public piégé, personne ne peut forcer une connexion non chiffrée. On ne l'active pas sur ton PC, sinon ton navigateur refuserait `http://localhost`.

Il est branché pour toutes les réponses dans `bootstrap/app.php` (`$middleware->append`).

### 3.2 HTTPS partout

- `app/Providers/AppServiceProvider.php` : en production, `URL::forceScheme('https')`. Tous les liens fabriqués par Laravel (reçus, liens WhatsApp, liens personnels) commencent par `https://`.
- `bootstrap/app.php` : `trustProxies(at: '127.0.0.1')`. Nginx reçoit la connexion HTTPS et la transmet à PHP sur le même serveur. Cette ligne dit à Laravel de croire Nginx quand il dit « la requête d'origine était en HTTPS ».
- `config/session.php` : en production, le cookie de session est `secure` par défaut. Il ne voyage jamais sur une connexion non chiffrée. Il était déjà `httpOnly` : le JavaScript ne peut pas le lire.

### 3.3 Le modèle de configuration : `.env.production.example`

C'est un modèle du fichier `.env` du serveur : `APP_DEBUG=false` (sinon une erreur afficherait le code et la configuration), logs journaliers gardés 14 jours, cookies sécurisés, sessions chiffrées. Comme `.env.example`, il ne contient **aucun secret** : les valeurs secrètes sont vides et marquées « À REMPLIR ». Un test le vérifie.

## 4. Le serveur : dossier `deploy/` et guide `docs/deploiement-vps.md`

- `deploy/nginx-alodo.conf` : la configuration du serveur web. Seul le dossier `public/` est visible depuis Internet. La compression **gzip** est activée (le CSS passe de 33 Ko à 7 Ko, important en 3G). Les fichiers de `/build` sont gardés un an dans le téléphone, car leur nom change à chaque version. `sw.js`, lui, n'est jamais gardé, sinon une mise à jour n'arriverait jamais.
- `deploy/deploy.sh` : met en ligne la dernière version de `main`. Chaque version va dans son propre dossier, et on ne bascule le lien `current` qu'à la toute fin. Si une étape rate, le site continue de tourner sur l'ancienne version. On garde les 5 dernières versions pour pouvoir revenir en arrière en une commande.
- `docs/deploiement-vps.md` : le guide complet, à suivre dans l'ordre : sécuriser le serveur, installer les logiciels, créer la base, installer Nginx et HTTPS (Let's Encrypt, gratuit), faire le premier déploiement, créer les tâches planifiées, mettre en place les sauvegardes et le test de restauration mensuel, puis la surveillance. Il finit par une liste à cocher avant d'ouvrir le pilote.

## 5. Les tests (191 au total, 7 nouveaux) : `tests/Feature/ProductionReadinessTest.php`

- sauvegarde PostgreSQL : la bonne commande `pg_dump`, avec le mot de passe dans `PGPASSWORD` et jamais dans les arguments ;
- un échec de `pg_dump` est signalé (code 1, message clair) et ne laisse pas de fichier ;
- sauvegarde SQLite réelle, vérification, et suppression des fichiers de plus de 30 jours ;
- la sauvegarde est bien dans le planificateur ;
- les en-têtes de sécurité sont présents, et HSTS est absent hors production ;
- en production : HSTS présent et liens en `https://` ;
- le modèle de production ne contient aucun secret.

Ces tests n'utilisent pas `RefreshDatabase`. Ils changent de connexion (une fausse PostgreSQL, un fichier SQLite) et n'ont pas besoin des tables d'Alodo. Avec `RefreshDatabase`, Laravel aurait essayé d'annuler sa transaction sur la mauvaise connexion.

## 6. Ce que tu dois décider ou faire

1. **Choisir un fournisseur SMS.** C'est le seul vrai bloquant : aujourd'hui, les codes de connexion ne sont écrits que dans les logs, donc personne ne peut se connecter en production. Dis-moi lequel tu veux. J'écrirai l'adaptateur : il suffit d'une classe qui respecte l'interface `SmsSender`, comme pour l'agrégateur de paiement.
2. **Louer le VPS et le nom de domaine**, puis suivre `docs/deploiement-vps.md`. Je peux t'accompagner étape par étape.
3. Toujours à trancher : le prix de l'abonnement (2 000 FCFA provisoire) et ce qui se passe à l'expiration.
