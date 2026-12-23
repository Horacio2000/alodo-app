# Sécurité : les points faibles F-1 à F-6, fichier par fichier

Branche : `fix/securite-faibles`. Elle part de `fix/securite-c1` parce qu'elle touche les mêmes fichiers de connexion : fusionne d'abord la PR C-1.

Comme d'habitude, chaque correction a d'abord un test qui échouait. Les tests sont regroupés dans `tests/Feature/SecurityHardeningTest.php`, plus un dans `OfflineSyncTest.php` et un test navigateur, `tests/e2e/securite.spec.js`.

---

## F-1 · On ne peut plus savoir qui utilise Alodo

**Le problème.** En tapant un numéro sur « Recevoir un code », on apprenait trois choses :
- s'il avait un compte (« Aucun compte pour ce numéro ») ;
- s'il avait un e-mail (« Aucune adresse e-mail n'est enregistrée ») ;
- **l'adresse e-mail elle-même** (« envoyé par e-mail à afi@… »).

Sur la connexion par PIN, « Il vous reste 4 essais » n'apparaissait que pour un vrai compte.

**La règle appliquée.** La réponse est **identique** que le numéro ait un compte ou non. On n'envoie rien à un numéro inconnu, mais on ne le dit pas.

- **`Auth/SendsLoginCode.php`** : nouvelle méthode `neutralCodeRedirect()`. Elle répond « Si ce numéro a un compte Alodo, un code à 6 chiffres vient d'être envoyé… Rien reçu ? Vérifiez le numéro, essayez l'autre moyen, ou créez un compte. »
- **`Auth/LoginController.php`** :
  - un numéro inconnu ou un compte sans e-mail reçoit cette même réponse ;
  - l'adresse e-mail n'est plus gardée en session, on la relit dans le compte au moment d'envoyer ;
  - le message d'erreur du PIN est toujours « Numéro ou code PIN incorrect. », sans compter les essais.
- **`Auth/VerifyCodeController.php`** :
  - la page du code n'affiche l'adresse e-mail que si la personne vient de la taper (inscription) ;
  - le bouton « Renvoyer » est neutre lui aussi.
- **`auth/login.blade.php`** : la règle « Après 5 erreurs, le code PIN est bloqué 15 minutes » est écrite pour tout le monde, sous le champ.
- **`auth/verify.blade.php`** :
  - « à l'adresse enregistrée dans votre compte » au lieu de l'adresse ;
  - un lien « S'inscrire ».

**Ce qui reste, et pourquoi.** Deux cas révèlent encore qu'un compte existe, et c'est voulu :
- « Ce numéro a déjà un compte » à l'inscription (C-1) : une inscription doit bien dire qu'on ne peut pas recréer le compte ;
- le message « PIN bloqué » : il n'apparaît qu'après 5 essais, et il est limité à 10 par minute.

## F-2 · Les images géantes sont refusées

**Le problème.** Une image PNG peut peser 2 Mo et annoncer 20 000 × 20 000 pixels. Pour la redimensionner, PHP doit la « déplier » en mémoire, soit environ 1,6 Go. La requête plante.

- **`config/alodo.php`** : `max_image_side => 4000`.
- **`UpdateProfileRequest.php` et `MutuelleRequest.php`** : la règle Laravel `dimensions:max_width=4000,max_height=4000`. Elle lit **seulement l'en-tête** du fichier, là où sont écrites les dimensions. Le refus arrive donc avant tout décodage.
- **`lang/fr/validation.php`** : le message « L'image … est trop grande : 4 000 pixels de côté au maximum. »

## F-3 · Les notifications ne partent que vers les navigateurs

**Le problème.** Pour envoyer une notification, **notre serveur** appelle l'adresse donnée par le navigateur. Avant, n'importe quelle adresse `https` était acceptée. Un utilisateur pouvait donc faire appeler au serveur une adresse interne : on appelle ça une **SSRF**.

- **`config/services.php`** : la liste `webpush.allowed_hosts`, avec les serveurs de Google (Chrome et Android), Mozilla (Firefox), Apple (Safari) et Microsoft (Edge).
- **`NotificationController.php`** : `isKnownPushService()` compare le nom de domaine.
  - Un nom qui commence par un point accepte les sous-domaines : `.notify.windows.com` accepte `wns2-par02p.notify.windows.com`.
  - Sinon, le nom doit être exact. Le test vérifie que `fcm.googleapis.com.example.com` est bien refusé.

## F-4 · Les essais de code sont comptés de façon atomique

**Le problème.** Avant, le code lisait le compteur, vérifiait « moins de 5 ? », puis l'augmentait. Imagine 20 essais envoyés **en même temps** : tous lisent « 0 essai », et tous passent la vérification.

- **`OtpService.php`** : une seule requête fait tout, `UPDATE … SET attempts = attempts + 1 WHERE attempts < 5 AND consumed_at IS NULL`. C'est la base de données qui traite les requêtes une par une : jamais plus de 5 essais ne sont comptés.
- Même idée pour « usage unique », sur le code **et** sur le lien magique : `UPDATE … SET consumed_at = now WHERE consumed_at IS NULL`. Si deux bons essais arrivent ensemble, un seul réussit.
- **Le test** vérifie que la requête contient bien la condition `"attempts" < ?`, puis qu'un code arrivé à la limite est refusé même s'il est bon.

## F-5 · Content-Security-Policy

**L'idée.** C'est une consigne envoyée au navigateur : « n'exécute que les scripts venus d'Alodo ». Blade échappe déjà tout, donc c'est une **ceinture de secours**. Si un jour un texte piégé passait, son `<script>` serait ignoré.

- **`SecurityHeaders.php`** : la nouvelle méthode `contentSecurityPolicy()`. Chaque ligne y est expliquée.
  - `script-src 'self'` : pas de script en ligne, pas de script d'un autre site.
  - Les styles en ligne restent permis. Quelques barres de progression ont leur largeur dans `style=""`, et un style ne peut pas voler de données.
  - Avec `npm run dev`, le serveur de Vite est autorisé automatiquement (fichier `public/hot`), jamais en production.
- **Deux bouts de JavaScript étaient écrits dans le HTML**, et la CSP les aurait bloqués :
  - `contributions/create.blade.php` : `onchange="…"` devient `data-navigate-on-change="…"` ;
  - `mutuelles/show.blade.php` : `onsubmit="return confirm(…)"` devient `data-confirm="…"`.
  - Leur comportement est maintenant dans **`resources/js/app.js`**.
- **Tests** :
  - PHPUnit vérifie l'en-tête, et qu'**aucune vue** ne contient de `on…="` ni de `<script>` en ligne. Les e-mails sont exclus, parce qu'ils ne sont pas affichés par le site ;
  - le test navigateur `tests/e2e/securite.spec.js` ouvre les pages principales et échoue si la console signale un blocage. Il vérifie aussi que choisir un membre recharge toujours la page.

## F-6 · La synchro ne révèle plus les cotisations d'un autre groupe

**Le problème.** En renvoyant l'identifiant d'une cotisation d'un autre groupe, on recevait « déjà reçu » avec son numéro.

- **`SyncController.php`** : on répond « déjà reçu » seulement si on peut encaisser dans **le groupe de cette cotisation**. Sinon, on répond « Vous ne pouvez pas encaisser dans ce groupe. », sans rien d'autre.

---

## Vérifications finales

- `php artisan test` : 320 réussis.
- `./vendor/bin/pint --test` : OK.
- `npm run build` : OK.
- `npm run test:e2e` : 18 réussis, dont les 6 nouveaux de la CSP.

## Ce que tu dois faire

- Fusionner d'abord la PR C-1, puis celle-ci.
- Pas de migration à lancer.
- Après le déploiement, ouvre le site sur ton téléphone. Si un écran ne marche plus, c'est que la CSP bloque quelque chose : dis-le-moi, avec la page concernée.
