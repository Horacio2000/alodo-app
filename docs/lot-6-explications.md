# Lot 6 expliqué : application installable, hors ligne, abonnement, administration

Ce document explique ce que fait le lot 6, pourquoi il est construit comme ça, et où se trouve chaque morceau.
Lis-le avec le code ouvert à côté dans VS Code.

Le lot 6 couvre, d'après les spécifications : **F-21** (abonnement), **F-22** (administration) et **NF-01 à NF-07** (performance, hors ligne, appareils d'entrée de gamme).

## 1. Le problème à résoudre

Un trésorier encaisse souvent les cotisations là où le réseau est mauvais : au marché, à la réunion, au village. Si Alodo ne marche qu'avec du réseau, il note sur un cahier et oublie de ressaisir. Le lot 6 répond à trois questions :

1. Comment ouvrir Alodo **sans réseau** ? (service worker + manifeste)
2. Comment **voir les dernières données** sans réseau ? (instantané dans IndexedDB)
3. Comment **encaisser sans réseau** puis envoyer plus tard, **sans créer de doublon** ? (file d'attente + synchronisation idempotente)

Ensuite viennent l'abonnement (comment Alodo gagne de l'argent) et l'administration (comment l'équipe Alodo surveille la plateforme).

## 2. L'application installable (PWA)

Une **PWA** (Progressive Web App) est un site web qui peut s'installer sur l'écran d'accueil du téléphone comme une vraie application, sans passer par le Play Store. Il faut deux choses : un **manifeste** et un **service worker**.

### 2.1 Le manifeste : `public/manifest.webmanifest`

C'est un petit fichier JSON qui dit au téléphone : le nom de l'application (« Alodo »), ses icônes, sa couleur, et la page d'ouverture (`start_url: /tableau-de-bord`). `display: standalone` veut dire « sans la barre d'adresse du navigateur » : ça ressemble à une application.

Les icônes sont dans `public/icons/` :
- `icon-192.png` et `icon-512.png` : les tailles demandées par Android ;
- `icon-maskable-512.png` : une version avec une marge, qu'Android peut découper en rond ou en carré sans couper le logo ;
- `apple-touch-icon.png` : pour l'iPhone.

Le manifeste est relié à chaque page dans `resources/views/components/layout.blade.php` (`<link rel="manifest">`).

### 2.2 Le service worker : `public/sw.js`

Un **service worker** est un script que le navigateur garde en arrière-plan. Toutes les requêtes de la page passent par lui, et il décide : répondre avec le réseau, ou avec une copie gardée en **cache**.

Nos règles (elles sont aussi écrites en commentaire en haut du fichier) :

| Ce qui est demandé | Stratégie | Pourquoi |
|---|---|---|
| Une page (navigation) | **Réseau d'abord**. Sans réseau, on affiche `/hors-ligne`. | Les données d'une tontine changent : on veut toujours la version fraîche quand c'est possible. |
| CSS, JS, icônes, polices | **Cache d'abord** | Leur nom contient une empreinte (`app-BDItWYMn.css`). Un fichier modifié change de nom, donc on ne risque jamais de servir une vieille version. |

Point important de sécurité : **on ne met jamais en cache une page qui contient des données personnelles**. Seule `/hors-ligne` est gardée, et elle est identique pour tout le monde (pas de nom, pas de chiffres dedans). Les données viennent d'ailleurs (IndexedDB, voir partie 3).

Ce qui se passe dans le fichier :
- `install` : le navigateur installe le service worker. On appelle `cacheOfflineShell()`, qui télécharge `/hors-ligne`, lit son HTML pour trouver les fichiers CSS/JS qu'elle utilise, et met le tout en cache.
- `activate` : on supprime les caches des anciennes versions.
- `fetch` : chaque requête, avec les règles du tableau.
- `message` : la page peut demander « rafraîchis la page hors ligne » (`refresh-offline-shell`). `resources/js/app.js` le fait une fois par jour quand il y a du réseau, pour récupérer les nouveaux fichiers après une mise à jour du site.

`const VERSION = 'alodo-v2'` : changer ce nom force tous les téléphones à réinstaller le service worker et à vider l'ancien cache. Pense à l'augmenter quand tu modifies `sw.js`.

Un bug trouvé en testant : Vite écrit les adresses des fichiers en entier (`http://localhost:8010/build/...`). Ma première expression régulière ne cherchait que `/build/...`, donc rien n'était mis en cache. Elle accepte maintenant les deux formes. C'est pour ça que la version est passée à `v2`.

Le service worker est enregistré dans `resources/js/app.js` (`navigator.serviceWorker.register('/sw.js')`). Attention : un navigateur n'accepte un service worker que sur **HTTPS** ou sur **localhost**. En production, le site devra être en HTTPS (de toute façon obligatoire).

## 3. Les données hors ligne : IndexedDB

### 3.1 C'est quoi IndexedDB ?

C'est une petite base de données **dans le navigateur du téléphone**. Contrairement à `localStorage` (qui ne garde que du texte, et peu), IndexedDB garde des objets et beaucoup de données. Tout le code est dans `resources/js/offline.js`.

La base s'appelle `alodo` et a deux « magasins » (comme des tables) :
- `snapshots` : la dernière photo connue de chaque groupe (clé : `groupId`) ;
- `queue` : les cotisations encaissées sans réseau, en attente d'envoi (clé : `client_uuid`).

### 3.2 L'instantané (snapshot)

Quand le trésorier ouvre une page de groupe ou la page « Encaisser » **avec du réseau**, le serveur ajoute dans la page un bloc JSON invisible :

```html
<script type="application/json" data-alodo-snapshot>{ ... }</script>
```

C'est le fichier `resources/views/partials/offline-snapshot.blade.php`. Le JavaScript (`saveSnapshot()` dans `offline.js`) lit ce bloc et le range dans IndexedDB.

Le contenu est fabriqué côté PHP par `app/Services/Offline/OfflineSnapshot.php` :
- le groupe (id, nom, montant de la cotisation, date de la photo) ;
- chaque membre : son nom, sa situation (« En retard de 5 000 FCFA… ») et le **montant suggéré** à encaisser.

`OfflineSnapshot::suggested()` calcule ce montant suggéré : le retard (ou ce qui reste à payer sur la prochaine échéance) plus les pénalités. Avant, ce calcul était dans `ContributionController` ; je l'ai déplacé ici pour que la page « Encaisser » en ligne et la page hors ligne proposent **exactement le même montant**. Une seule règle, un seul endroit.

Seuls les trésoriers et présidents reçoivent l'instantané (`GroupController::show` vérifie `recordOperations`). Un simple membre n'en a pas besoin.

### 3.3 Le téléphone partagé

Au Bénin, un téléphone est souvent partagé. Deux protections :
- chaque donnée enregistrée porte l'identifiant de l'utilisateur (balise `<meta name="alodo-user">` dans le layout). Si quelqu'un d'autre se connecte sur le même téléphone, il ne voit pas la file ni les groupes du précédent ;
- quand une page sans utilisateur s'affiche (par exemple la page de connexion après une déconnexion), `start()` **efface les instantanés**. La file d'attente, elle, est gardée : ce sont des paiements déjà reçus en espèces, on ne doit pas les perdre. Elle partira à la prochaine connexion de la même personne.

### 3.4 La page hors ligne : `resources/views/offline.blade.php`

C'est la page que le service worker affiche quand il n'y a pas de réseau. Elle est volontairement vide de données : `renderOfflinePage()` dans `offline.js` la remplit avec les instantanés d'IndexedDB. Le trésorier voit ses groupes, ses membres, leurs retards (avec la date de la photo), et peut encaisser.

## 4. Encaisser sans réseau, puis synchroniser

### 4.1 La file d'attente

Sur la page « Encaisser » (`resources/views/contributions/create.blade.php`), le formulaire porte l'attribut `data-offline-form`. `interceptContributionForm()` écoute l'envoi du formulaire :
- **avec réseau** : rien ne change, le formulaire part normalement ;
- **sans réseau** (`navigator.onLine` est faux) : on empêche l'envoi, et on range la cotisation dans le magasin `queue` avec un `client_uuid` tout neuf.

Une bannière (`[data-queue-banner]` dans le layout) affiche « 2 cotisation(s) en attente d'envoi ».

### 4.2 L'envoi : `POST /sync/operations`

Dès que le réseau revient (événement `online`), ou à l'ouverture de n'importe quelle page, `sync()` envoie toute la file en une seule requête. Côté serveur, c'est `app/Http/Controllers/SyncController.php`.

Pour chaque cotisation, le contrôleur répond un statut :
- `ok` : enregistrée ;
- `deja_recu` : ce `client_uuid` existe déjà (l'envoi précédent était arrivé mais la réponse s'était perdue). On ne crée **rien** de nouveau ;
- `refuse` : erreur de validation (membre retiré du groupe, montant faux…). Les autres cotisations passent quand même, et celle-ci reste dans la file avec le message, pour que le trésorier décide.

C'est le **`client_uuid`** (déjà prévu au lot 2) qui rend l'opération **idempotente** : on peut envoyer dix fois la même chose, elle n'est enregistrée qu'une fois. C'est la clé pour un réseau 3G qui coupe au mauvais moment.

Le contrôleur réutilise `ContributionService`, le même que le formulaire en ligne : mêmes règles (ordre de paiement retard → pénalités → avance), même journal. Il n'y a pas de deuxième façon d'enregistrer de l'argent.

La route est limitée à 30 appels par minute (`throttle:30,1` dans `routes/web.php`) et demande d'être connecté.

### 4.3 Les doublons probables : `app/Services/Ledger/DuplicateDetector.php`

Le `client_uuid` protège contre le **même** envoi répété. Mais un autre cas existe : le trésorier encaisse hors ligne, puis un collègue encaisse la même cotisation en ligne. Ce sont deux saisies différentes, avec deux `client_uuid` différents.

On ne peut pas savoir à coup sûr si c'est une erreur (le membre a peut-être vraiment payé deux fois). Donc la règle est : **on garde tout, et on signale**. Deux cotisations du même membre, à la même date, pour le même montant total, sont marquées « Doublon probable ». La pastille apparaît dans l'historique du membre (`resources/views/members/_history.blade.php`), et la réponse de synchronisation donne un lien vers la fiche. Le trésorier corrige avec une annulation s'il le faut, comme d'habitude. On ne supprime jamais rien (règle du journal immuable).

## 5. L'abonnement (F-21)

### 5.1 Le modèle

Nouvelle table `subscriptions` (migration `database/migrations/2026_12_08_000001_create_subscriptions_and_admin_columns.php`), modèle `app/Models/Subscription.php`. Une ligne = un paiement d'abonnement pour un groupe : nombre de mois, montant, numéro Mobile Money, référence, statut (`en_attente`, `payee`, `echouee`), et dates de début et de fin.

L'abonnement est **par groupe** et payé **à part**, par le président. Alodo ne prend **jamais** d'argent dans la cagnotte : c'est écrit sur l'écran, pour rassurer.

### 5.2 Le service : `app/Services/Subscriptions/SubscriptionService.php`

- `paidUntil()` : jusqu'à quand le groupe est payé (la plus grande date de fin des paiements réussis).
- `status()` : `gratuit` (jamais payé), `actif`, `bientot` (fin dans 7 jours ou moins) ou `expire`.
- `canAddMember()` : la limite de l'offre gratuite (voir 5.4).
- `start()` : crée un paiement « en attente » et demande à l'agrégateur une adresse de paiement.
- `confirm()` : appelé quand l'agrégateur dit « payé ». Deux protections :
  - `lockForUpdate()` verrouille la ligne : si deux confirmations arrivent en même temps, la deuxième attend ;
  - si le paiement est déjà `payee`, on ne fait rien. Confirmer deux fois ne donne **pas** deux mois gratuits (il y a un test pour ça).
  - les mois s'ajoutent **après** la fin actuelle. Payer en avance ne fait rien perdre. Dans le navigateur : abonnement jusqu'au 12/12/2026, je paie 1 mois, il passe au 12/01/2027.

Chaque paiement réussi est écrit dans le journal des actions (`subscription.paid`).

### 5.3 L'agrégateur Mobile Money : une interface

`app/Services/Payments/PaymentGateway.php` est une **interface** : une liste de méthodes que tout agrégateur doit avoir (`createTransaction`, `verifyWebhookSignature`, `fetchStatus`). Le reste de l'application ne parle qu'à cette interface, jamais directement à FedaPay ou KkiaPay.

Pour l'instant, il n'y a qu'une seule implémentation : `app/Services/Payments/SimulationGateway.php`. Elle affiche une page « Paiement simulé » (`resources/views/subscriptions/simulate.blade.php`) avec un bouton « Simuler un paiement réussi ». **Aucun argent ne circule.** Elle refuse de fonctionner en production (`guard()` lance une erreur, et les routes de simulation répondent 404).

Le choix de l'implémentation se fait dans `app/Providers/AppServiceProvider.php`, avec la variable `PAYMENT_GATEWAY` du fichier `.env`. Le jour où tu as ton compte marchand FedaPay ou KkiaPay, il suffira d'écrire une classe `FedaPayGateway` qui respecte l'interface, et de changer `PAYMENT_GATEWAY`. Rien d'autre ne bouge. C'est tout l'intérêt d'une interface.

Le webhook Mobile Money (`/webhooks/...`) répond toujours 501 « pas encore fait » : il sera branché avec le vrai agrégateur.

### 5.4 Les réglages : `config/alodo.php`, bloc `subscription`

| Réglage | Valeur | Variable `.env` |
|---|---|---|
| Prix par mois | 2 000 FCFA (**à confirmer**, je l'ai inventé) | `SUBSCRIPTION_MONTHLY_FCFA` |
| Durées proposées | 1, 3 ou 12 mois | |
| Alerte avant la fin | 7 jours | |
| Limite de membres de l'offre gratuite | **désactivée** (vide) | `SUBSCRIPTION_FREE_MAX_MEMBERS` |
| Agrégateur | `simulation` | `PAYMENT_GATEWAY` |

Aucun secret dans `.env.example` : seulement ces valeurs sans danger.

### 5.5 Les écrans

- `resources/views/subscriptions/show.blade.php` (`/groupes/{id}/abonnement`) : état de l'abonnement, choix de la durée, numéro qui paie, historique des paiements. Seul le **président** y a accès (`manageSubscription` dans `app/Policies/GroupPolicy.php`).
- Sur la page du groupe (`resources/views/groups/show.blade.php`), une bannière rouge « Votre abonnement Alodo se termine dans 5 jour(s) — Renouveler » apparaît quand la fin approche ou est passée.
- Contrôleur : `app/Http/Controllers/SubscriptionController.php`. Il vérifie le numéro avec la règle `BeninPhone` du lot 1, et refuse une durée qui n'est pas dans la liste.

**Ce qui se passe à l'expiration :** pour l'instant, rien n'est bloqué, on affiche juste l'alerte. Couper l'accès à une tontine en plein cycle serait dangereux (les membres ne verraient plus leur argent). C'est une décision à prendre ensemble.

## 6. L'administration (F-22)

### 6.1 Qui est administrateur ?

Nouvelles colonnes dans `users` (même migration) : `is_admin`, `suspended_at`, `suspension_reason`. Elles ne sont **pas** dans `$fillable` du modèle `User` : impossible de devenir administrateur en ajoutant un champ à un formulaire. On les change avec `forceFill()`, uniquement dans le code qui en a le droit.

On nomme un administrateur avec une commande (dans `routes/console.php`) :

```
php artisan alodo:admin 0197000001
php artisan alodo:admin 0197000001 --retirer
```

Il n'y a volontairement **pas** de bouton « nommer administrateur » dans l'interface : ça doit rester une action rare, faite par quelqu'un qui a accès au serveur.

La permission s'appelle `admin` (un **Gate**, défini dans `AppServiceProvider`) : administrateur ET pas suspendu. Les routes `/admin` sont protégées par `can:admin`, et le lien « Admin » du menu n'apparaît que pour eux (`@can('admin')` dans le layout).

### 6.2 Les écrans : `app/Http/Controllers/AdminController.php`

- `/admin` : les indicateurs (utilisateurs, nouveaux sur 30 jours, groupes, groupes actifs, adhésions, opérations du mois, abonnements en cours, montant encaissé ce mois, comptes suspendus) et les dernières actions d'administration.
- `/admin/groupes` : recherche par nom, avec le président, le nombre de membres et la date de fin d'abonnement.
- `/admin/comptes` : recherche par nom ou numéro, bouton « Suspendre » (avec un motif obligatoire) et « Réactiver ».

Les vues sont dans `resources/views/admin/`.

### 6.3 Suspendre un compte

Suspendre écrit `suspended_at` et le motif, et l'action va dans le journal (`user.suspended`). Le middleware `app/Http/Middleware/EnsureAccountIsActive.php` est ajouté à **toutes** les pages web (`bootstrap/app.php`) : à la requête suivante, un compte suspendu est déconnecté et voit un message. Un administrateur ne peut pas être suspendu (on ne se bloque pas soi-même par erreur).

Un **middleware**, c'est un filtre qui s'exécute avant chaque page. C'est le bon endroit pour une règle qui vaut partout.

## 7. Le poids des pages (NF-01 à NF-04)

- J'ai **retiré axios** (`package.json`, et le fichier `resources/js/bootstrap.js` qui le chargeait). C'est une bibliothèque pour faire des requêtes HTTP, installée par défaut par Laravel. On n'en a pas besoin : le navigateur sait le faire avec `fetch()`. Résultat : le JavaScript passe de **61 Ko à 8 Ko**. Sur un téléphone d'entrée de gamme en 3G, c'est la différence la plus visible.
- Les spécifications parlent d'Alpine.js. Je ne l'ai pas ajouté : quelques lignes de JavaScript simple suffisent pour nos besoins, et c'est 15 Ko de moins. On pourra l'ajouter si l'interface devient plus riche.
- CSS : 33 Ko avant compression. En production, le serveur web devra compresser les fichiers (gzip ou Brotli) : ça divise environ par 5.

## 8. Les données de démo (`database/seeders/DatabaseSeeder.php`)

- Afi (0197000001) est administratrice.
- La « Tontine du lundi » a un abonnement payé qui se termine dans 5 jours : tu vois tout de suite la bannière de renouvellement.

## 9. Les tests (174 au total, 19 nouveaux)

`tests/Feature/OfflineSyncTest.php` (hors ligne) :
- les fichiers de l'application installable existent (manifeste, service worker, icônes) ;
- les pages du trésorier contiennent l'instantané ;
- **cinq saisies hors ligne, puis reconnexion, sans doublon** (on envoie deux fois, la deuxième répond `deja_recu`) ;
- la réponse donne la nouvelle situation du membre ;
- deux saisies de la même cotisation sont gardées et signalées ;
- une saisie refusée n'empêche pas les autres ;
- un simple membre ne peut pas synchroniser, et il faut être connecté.

`tests/Feature/SubscriptionAdminTest.php` (abonnement et administration) :
- le président paie et l'abonnement devient actif ;
- confirmer deux fois ne prolonge pas deux fois ;
- payer avant la fin ajoute les mois à la suite ;
- alerte avant expiration, puis expiration ;
- seul le président gère l'abonnement, une durée non proposée est refusée ;
- la limite de l'offre gratuite, quand elle est configurée ;
- l'administration est réservée aux administrateurs ;
- suspendre déconnecte, réactiver libère, un administrateur ne peut pas être suspendu ;
- la commande `alodo:admin`.

## 10. Pour essayer chez toi

```
php artisan migrate
php artisan db:seed      # seulement sur une base de test : le seeder recrée les données de démo
npm run build
php artisan serve
```

1. Connecte-toi avec Kossi (0197000002, trésorier). Ouvre la « Tontine du lundi » puis « Encaisser » : l'instantané est enregistré.
2. Dans Chrome, ouvre les outils de développement (F12), onglet **Application** : tu vois le service worker, le cache `alodo-v2` et la base IndexedDB `alodo`.
3. Onglet **Réseau** : coche « Hors connexion ». Recharge la page : la page hors ligne s'affiche avec tes données. Encaisse une cotisation : elle part dans la file.
4. Décoche « Hors connexion » : la cotisation est envoyée toute seule, et la bannière le confirme.
5. Connecte-toi avec Afi (0197000001) : menu « Admin », et sur le groupe, la bannière d'abonnement. Clique « Renouveler », puis « Simuler un paiement réussi ».

## 11. Ce qui n'est pas encore fait

- **Prix de l'abonnement** : 2 000 FCFA est un chiffre provisoire, à confirmer.
- **Vrai agrégateur Mobile Money** (FedaPay ou KkiaPay) : il faut d'abord le compte marchand. Le webhook répond 501 en attendant.
- **Que faire à l'expiration** : aujourd'hui on alerte seulement, on ne bloque rien.
- **Tests sur de vrais téléphones d'entrée de gamme en 3G** : j'ai testé avec Edge sur PC (hors ligne réel en coupant le serveur), pas sur un vrai téléphone. Lighthouse (l'outil de mesure de Google) n'a pas encore été lancé.
- **Compression gzip/Brotli** à activer sur le serveur de production.
- Restes des lots précédents : F-08 (échange de tours), et le versement automatique dans la caisse sociale (RM-14).
