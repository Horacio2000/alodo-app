# QA, lot 1 : ce qui a été corrigé, fichier par fichier

Ce lot corrige les 8 problèmes « majeurs » de l'audit (`docs/qa.md`), plus QA-10. Pour chacun, la méthode est la même :

1. **D'abord le test**, qui reproduit le problème. On le lance : il échoue (rouge). C'est la preuve que le test « voit » le bug.
2. **Ensuite la correction.** On relance : le test passe (vert).
3. Le test reste dans le projet. Si quelqu'un réintroduit le bug plus tard, la CI GitHub le signale.

Branche : `fix/qa-lot-1`, un commit par correction.

---

## QA-07 · Le membre arrivé en cours de cycle (option B)

**Le problème.** Un membre ajouté le 21 décembre dans un groupe commencé en septembre devait tout de suite les échéances de septembre, octobre et novembre. La nuit même, il recevait 3 pénalités de 500 FCFA pour des échéances d'avant son arrivée.

**La règle choisie (option B).** Il doit bien rattraper les échéances passées, mais sans aucune pénalité pour celles d'avant son arrivée. Sa fiche affiche « À rattraper : 15 000 FCFA » et non « En retard ».

### `database/migrations/2026_12_21_000001_add_joined_on_to_memberships.php`
- Ajoute une colonne `joined_on` (date d'arrivée) à `memberships`. Elle peut rester vide (`nullable`).
- **Vide veut dire « membre depuis le début ».** C'est le cas de tous les membres déjà en base, donc rien ne change pour eux.

### `app/Models/Membership.php`
- `joined_on` est ajouté à la liste `Fillable`, pour pouvoir le remplir avec `create([...])`.
- Il est aussi ajouté aux `casts` en `immutable_date`. Laravel le transforme alors en objet date, qu'on peut comparer avec `lt()`, « plus tôt que ».

### `app/Services/Members/MemberService.php`
- Quand on ajoute un membre **après** la date de début du groupe, on enregistre `joined_on = aujourd'hui`. Avant ou le jour même, on laisse vide.

### `app/Services/Ledger/Balance.php`
- Nouveau champ `dueBeforeJoining` : le total des échéances qui tombaient avant l'arrivée du membre.
- Nouvelle méthode `catchUp()`, « à rattraper ».
  - Les paiements du membre règlent d'abord ses échéances d'après son arrivée.
  - Le rattrapage est ce qui reste dû sur les échéances d'avant son arrivée.
- `isLate()` ne regarde plus que les échéances d'après l'arrivée : rattraper n'est pas être en retard.
- `summary()` affiche « À rattraper : X », ou « En retard de Y, à rattraper X » quand les deux existent.

### `app/Services/Ledger/MemberLedger.php`
- Calcule `dueBeforeJoining` : il additionne les échéances dont la date est avant `joined_on`.

### `app/Services/Ledger/PenaltyService.php`
- Dans la boucle des échéances, une échéance d'avant l'arrivée est **sautée** (`continue`). Elle ne reçoit jamais de pénalité.

### Vues `groups/show.blade.php` et `members/space.blade.php`, et `ReminderController.php`
- La pastille affiche « À rattraper » au lieu de « Payé » ou « En retard ».
- Le message de rappel WhatsApp sépare les deux montants.
  - « Cotisations en retard »
  - « À rattraper (échéances d'avant votre arrivée) »

### `database/seeders/DatabaseSeeder.php`
- Les membres de la démo sont ajoutés « aujourd'hui » dans un groupe qui a 2 mois. On remet leur `joined_on` à vide : la démo raconte un groupe dont tout le monde était là au départ.

### Le test : `tests/Feature/LateJoinerTest.php`
- Il rejoue le cas de l'audit. Le groupe commence le 5 janvier, et un membre arrive le 10 mars.
- Il vérifie :
  - aucune pénalité pour janvier, février et mars, alors que le membre fondateur, lui, est pénalisé ;
  - le solde affiche « À rattraper : 15 000 FCFA » ;
  - une échéance d'avril non payée est bien pénalisée ;
  - le rattrapage baisse quand le membre paie.
- **Avant la correction**, 6 tests sur 7 échouaient. C'est exactement le bug de l'audit.

---

## QA-08 · Le bouton « retour » après la déconnexion

**Le problème.** Sur un téléphone partagé, on se déconnecte, on appuie sur « retour »… et la fiche de Rachida (ses dettes, son numéro) réapparaît. Le navigateur l'avait gardée en mémoire.

### `app/Http/Middleware/SecurityHeaders.php`
- Ce middleware ajoute déjà des en-têtes de sécurité à chaque réponse.
- Il ajoute maintenant `Cache-Control: no-store, private`. Il le fait quand quelqu'un est connecté, et sur les liens personnels des membres (`/a/{jeton}`).
- `no-store` veut dire « ne garde **aucune** copie de cette page ». L'ancien `no-cache` disait seulement « vérifie avant de réutiliser », et le bouton retour l'ignore.
- Le site public, lui, reste rapide : il peut toujours être gardé en cache.

### Le test : `tests/Feature/PrivatePagesCacheTest.php`
- Il ouvre le tableau de bord, la page groupe et le profil d'un utilisateur connecté, puis le lien personnel d'un membre.
- Il vérifie que `no-store` est présent. Il vérifie aussi que la page d'accueil publique ne l'a pas.
- Avant la correction, l'en-tête valait `no-cache, private`, et le test échouait.

---

## QA-06 · Une cotisation datée de 1900

**Le problème.** Une faute de frappe (1926 au lieu de 2026) passait sans erreur. Elle créait une cotisation qui faussait le bilan et les pénalités.

### `app/Support/PaymentDate.php` (nouveau)
- La règle tient **à un seul endroit** : la date doit être entre le début du groupe et aujourd'hui.
- `rules($group)` donne les règles Laravel : `after_or_equal:<début du groupe>` et `before_or_equal:today`.
- `messages($group)` donne les messages clairs :
  - « La date ne peut pas être avant le début du groupe (05/01/2026). »
  - « La date ne peut pas être dans le futur. »
- `error($group, $date)` sert à la saisie hors ligne, qui valide les cotisations une par une.

### Fichiers qui l'utilisent
- `StoreContributionRequest.php` (cotisation), `PayoutController.php` (versement de la cagnotte), `SocialFundController.php` (entrée, contributions, sortie de la caisse sociale), `SyncController.php` (cotisations saisies sans réseau).
- **Pourquoi un fichier commun ?** Sans lui, on aurait 6 copies de la même règle. Le jour où on en change une, on oublie les autres : c'est comme ça que les bugs reviennent.

### Les vues `contributions/create`, `payouts/create` et `social-fund/show`
- Le champ date reçoit un `min` (la date de début du groupe). Le calendrier du téléphone grise alors les dates impossibles.
- C'est un confort seulement : la vraie protection reste côté serveur, car un `min` HTML se contourne facilement.

### Le test : `tests/Feature/PaymentDateTest.php`
- Il envoie une cotisation datée du 1er janvier 1900. Elle doit être refusée avec le bon message, et aucune opération ne doit être créée.
- La veille du début du groupe est refusée, le jour du début est accepté, demain est refusé.
- Il vérifie aussi le versement, les trois formulaires de la caisse sociale et la saisie hors ligne.

---

## QA-04 et QA-05 · Tout en français

**Le problème.** Les pages d'erreur (404, 403, 419…) étaient celles de Laravel, en anglais. Certains messages de formulaire étaient en anglais (« The email field must be… ») ou techniques (« Le champ paid on »).

### `resources/views/errors/` (nouveau dossier)
- **Comment ça marche :** quand une erreur 404 arrive, Laravel cherche automatiquement `errors/404.blade.php`. S'il ne le trouve pas, il affiche sa page anglaise.
- `layout.blade.php` est le modèle commun : logo, titre, explication, boutons. Il est volontairement simple, sans base de données, car une page 500 doit s'afficher même quand le serveur va mal.
- Les pages :
  - `403` : « Accès refusé » ;
  - `404` : « Page introuvable » ;
  - `419` : « Page expirée », avec « Reconnectez-vous », la saisie n'a pas été enregistrée ;
  - `429` : « Trop de tentatives » ;
  - `500` : « Un problème est survenu » ;
  - `503` : « Alodo revient vite », pendant une mise à jour.

### `lang/fr/validation.php`
- Toutes les règles utilisées dans Alodo ont un message français (`email`, `unique`, `numeric`, `min.array`, `uuid`…).
- `values` traduit les mots écrits dans les règles : `today` devient « aujourd'hui ».
- `attributes` donne un nom lisible à chaque champ, par exemple `paid_on` → « date », `penalty_kind` → « type de pénalité », `amount_fcfa` → « montant ».

### Le test : `tests/Feature/FrenchMessagesTest.php`
- Il ouvre chaque page d'erreur et vérifie `lang="fr"`, et qu'aucun mot anglais n'apparaît (« The », « field », « Not Found »…).
- Il fait échouer exprès 25 règles de validation et vérifie chaque message.
- Il envoie 17 formulaires remplis de travers et vérifie que chaque erreur est en français, **sans nom technique**. Un mot avec un tiret bas, comme `paid_on`, fait échouer le test.
- J'ai vérifié qu'avec l'ancien fichier de traduction, le test échoue bien.

---

## QA-02 · Le contraste du rouge

**Le problème.** Le blanc sur le rouge `#D94535` donne un contraste de 4,33. La norme WCAG demande au moins 4,5 pour qu'un texte soit lisible par tous, par exemple au soleil ou avec une vue faible.

### `resources/css/app.css`
- `--color-rouge` passe à **`#CC3D2E`** (contraste 4,91). Tous les boutons `btn-primaire` et tous les fonds `bg-rouge` changent d'un coup, parce qu'ils utilisent cette variable.
- Nouvelle variable `--color-rouge-logo: #D94535` : le point du logo garde sa couleur d'origine, car il n'a jamais de texte dessus.

### `components/site/appel-final.blade.php`
- Sur le grand bandeau rouge, `text-white/90` et `text-white/80` deviennent `text-white`.
- Un blanc transparent laisse passer le rouge, et le contraste tombe à 3,8 et 3,3.

### `components/site/pied-de-page.blade.php`
- Sur le fond sombre, `text-white/45`, `/50` et `/55` deviennent `text-white/60`. Le contraste passe à 6,48 ; `/45` ne donnait que 4,28.

### `mail/login-code.blade.php`
- Le bouton de l'e-mail de connexion passe aussi en `#CC3D2E`. La fine bande rouge en haut des e-mails garde `#D94535`, car elle est décorative.

### Le test : `tests/Feature/ColorContrastTest.php`
- Il lit les **vraies** couleurs dans `app.css`, puis calcule le contraste avec la formule officielle WCAG (luminance relative).
- Il vérifie :
  - le blanc sur le rouge ;
  - chaque couleur de texte sur fond blanc et sur fond brume ;
  - les pastilles « En retard » et « Payé ».
- Il parcourt toutes les vues :
  - aucun `text-white/…` dans un bloc `bg-rouge` ;
  - aucun `text-white/…` sous 60.

---

## QA-03 · La barre de l'administration sur téléphone

**Le problème.** À 360 px de large, les 4 onglets de `/admin` débordaient de 148 px, et toute la page défilait sur le côté.

### `resources/views/admin/_nav.blade.php`
- Ajout de `flex-wrap` : quand il n'y a plus de place, les onglets passent à la ligne.

### Le test : Playwright (`tests/e2e/admin-mobile.spec.js`)
- **Pourquoi pas PHPUnit ?** PHPUnit lit le HTML mais ne l'affiche pas : il ne peut pas savoir si quelque chose déborde. Playwright pilote un vrai navigateur Chrome.
- Le test ouvre les 4 pages admin à 360 px et compare la largeur de la page avec celle de l'écran (`scrollWidth`). Avant la correction : « la page déborde de 148px ».

### Les fichiers de Playwright
- `playwright.config.js` : où sont les tests, quelle adresse ouvrir, et un téléphone simulé (Pixel 5).
- `tests/e2e/global-setup.js` : se connecte **une seule fois** et garde la session. La connexion est limitée à 10 essais par minute, notre protection anti-force brute, et chaque test reprend cette session.
- `tests/e2e/helpers.js` : les vérifications communes (`expectAccessible`, `expectNoHorizontalScroll`).
- `database/seeders/E2eSeeder.php` : la démo, plus un PIN de **test** pour Afi (135790).
  - Ce PIN n'existe que dans la base jetable des tests.
  - Le seeder refuse de tourner en production.
- `tests/e2e/README.md` : comment lancer ces tests sur ton ordinateur, sans toucher à PostgreSQL.
- `package.json` : `@playwright/test` et `@axe-core/playwright` en dépendances de développement, et la commande `npm run test:e2e`.

---

## CI : le test d'accessibilité axe

### `.github/workflows/tests.yml` : nouveau job « navigateur »
- À chaque push, GitHub :
  - installe Chrome ;
  - crée une base SQLite jetable avec `E2eSeeder` ;
  - lance le serveur ;
  - exécute `npm run test:e2e`.
- Le `.env` de la CI est écrit avec `MAIL_MAILER=log` : aucun vrai e-mail ne part pendant les tests.
- En cas d'échec, les captures et les journaux sont téléchargeables 7 jours dans l'onglet « Actions ».

### `tests/e2e/accessibilite.spec.js`
- **axe-core** est un outil qui vérifie automatiquement des dizaines de règles d'accessibilité : contrastes, boutons sans nom, champs sans étiquette…
- Le test passe sur les pages clés : accueil, connexion, contact, tableau de bord, page groupe, fiche membre et saisie de cotisation.
- Il **échoue sur toute violation « serious » ou « critical »**.

### QA-10, corrigé au passage (`groups/show.blade.php`)
- axe a trouvé une violation « serious » : la barre de progression des paiements n'avait pas de nom.
- Sans correction, la nouvelle CI aurait été rouge dès le premier jour. J'ai ajouté :
  - `aria-label="Membres à jour"` ;
  - `aria-valuetext="3 sur 5 à jour"`, ce que le lecteur d'écran lit à voix haute.

---

## QA-09 · Les requêtes N+1

**Le problème.** Pour afficher la page d'un groupe, Alodo calculait le solde de chaque membre **un par un**, avec 6 à 8 requêtes SQL chacun. C'est le problème « N+1 » : 1 requête pour la liste, puis N requêtes de plus, une par membre. Avec 7 membres : 100 requêtes. Sur un serveur au Bénin et un téléphone en 3G, chaque requête rallonge l'attente.

### `app/Services/Ledger/MemberLedger.php`
- Nouvelle méthode `balances($memberships)` : tous les soldes d'un coup.
  - **Une** requête additionne les paiements et les pénalités de tous les membres, avec `GROUP BY membership_id, type`. La base fait les additions en une fois.
  - Le cycle en cours et le nombre de tours sont lus **une** fois par groupe, et gardés en mémoire pendant le calcul. Cette mémoire est vidée à la fin (`finally`), pour ne jamais servir une valeur périmée après un enregistrement.
- `rows()` donne la forme utilisée par les pages : `[membre, solde]`.
- `batch()` permet à une autre boucle d'utiliser la même mémoire du cycle.
- `balance($membre)`, pour un seul membre, marche comme avant.

### Les pages et services qui l'utilisent
- `GroupController`, `ReminderController`, `MemberSpaceController`, `OfflineSnapshot`, `GroupReport` (bilan et PDF), `DailyNotifications` et `ManagerStats` (tableau de bord).
- `->each->setRelation('group', $group)` donne à chaque membre le groupe **déjà chargé**, au lieu de le relire 7 fois.
- Dans `ManagerStats`, les paiements de tous les membres sont chargés en une requête avec `with('validPayments')`.
- Le montant « en retard » du tableau de bord n'inclut plus ce qu'un nouveau membre doit rattraper (QA-07).

### `app/Models/User.php` et `app/Models/Membership.php`
- `roleIn($group)` (« quel est mon rôle dans ce groupe ? ») était posé 14 fois par page, une fois par bouton `@can`. La réponse est maintenant gardée **le temps de la requête HTTP**.
- Dès qu'un membre est enregistré ou supprimé (rôle changé, membre retiré), `Membership` efface cette mémoire. Pas de risque de garder un ancien rôle.

### Le test : `tests/Feature/QueryCountTest.php`
- Il compte les requêtes SQL (`DB::listen`) sur 5 pages lourdes, avec les 5 membres de la démo. Puis il ajoute 10 membres et compte à nouveau.
- **Le nombre ne doit pas grandir avec les membres.** Avant : tableau de bord 92 → 232. Après : il reste stable.
- Il active aussi le mode strict de Laravel (`preventLazyLoading`). Une relation chargée « en douce » dans une boucle déclenche une erreur. Avant la correction : « Attempted to lazy load [group] on model Membership ».
- **Résultat sur la page groupe : environ 100 requêtes avant, 30 après.**

---

## QA-01 · Les textes « à remplir » (test seulement)

Les vraies informations légales manquent encore (forme juridique, RCCM, IFU, hébergeur…). Je n'ai donc pas touché aux textes.

### `tests/Feature/PlaceholderTextTest.php`
- Il ouvre toutes les pages publiques et cherche la classe `a-remplir`.
- **Pour l'instant**, il est marqué « incomplet » : un symbole jaune dans `php artisan test`, avec la liste des pages concernées. La CI reste verte.
- **Pour la mise en ligne**, `ALODO_LAUNCH_CHECK=1 php artisan test --filter=PlaceholderText` le rend bloquant. Cette étape est ajoutée à la liste « Avant d'ouvrir le pilote » de `docs/deploiement-vps.md`.

---

## Vérifications finales

- `php artisan test` : tout passe, avec 1 test « incomplet » (QA-01).
- `./vendor/bin/pint --test` : le style du code est propre.
- `npm run build` : le CSS et le JS se construisent.
- `npm run test:e2e` : les 9 tests navigateur passent (accessibilité et débordement).

## Ce qui reste

- **QA-01** : tes informations légales.
- **Mineurs QA-11 à QA-21** (QA-10 est fait). Ils peuvent former un lot 2 :
  - tableau du bilan au clavier ;
  - focus sur le premier champ en erreur ;
  - lien « Aller au contenu » ;
  - bouton Annuler de l'historique ;
  - page groupe en 360 px ;
  - tour en retard signalé ;
  - session expirée ;
  - message « compte sans PIN » ;
  - WhatsApp du site ;
  - sitemap ;
  - « en retard » le jour même.
