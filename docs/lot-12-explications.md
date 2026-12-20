# Lot 12 : le code PIN à 6 chiffres, et plus aucun SMS

Ta décision du 20/12/2026 : « créer un code à 6 chiffres, enlever l'option SMS complètement, même dans les packs, garder WhatsApp et e-mail ».

Ce document explique ce qui a changé, fichier par fichier, et pourquoi chaque choix a été fait.

---

## 1. L'idée générale

Avant ce lot, chaque connexion demandait un code reçu (WhatsApp, e-mail ou SMS). Ça marche, mais :

- chaque connexion coûte un message (2 à 3 FCFA sur WhatsApp, bien plus en SMS) ;
- il faut du réseau et attendre le message ;
- un trésorier qui change de téléphone ou vide son cache doit recommencer.

Maintenant :

| Situation | Ce que fait la personne | Messages envoyés |
|---|---|---|
| Inscription | Code reçu sur WhatsApp ou par e-mail, puis choix du PIN | 1 |
| Tous les jours | Numéro + PIN | **0** |
| PIN oublié, nouveau téléphone | « Code PIN oublié ? », code reçu, nouveau PIN | 1 |
| Compte créé avant ce lot | « Recevoir un code », puis choix du PIN | 1, une seule fois |

Le code reçu ne disparaît pas : c'est lui qui prouve que tu possèdes bien le numéro. Le PIN, lui, évite de le redemander à chaque fois.

---

## 2. La sécurité d'un PIN à 6 chiffres

Un PIN de 6 chiffres, c'est 1 million de possibilités. C'est **peu** pour un ordinateur qui essaie tout. On compense avec 5 protections :

1. **Haché, jamais en clair.** On stocke `Hash::make($pin)` (bcrypt), comme un mot de passe. Même quelqu'un qui volerait la base de données ne lirait pas les PIN. Et bcrypt est volontairement lent, ce qui rend les essais en masse très coûteux.
2. **Blocage.** 5 erreurs de suite et le PIN est bloqué 15 minutes. Un voleur ne peut donc tester que 5 PIN par quart d'heure, soit environ 480 par jour : il lui faudrait plus de 5 ans pour essayer le million de combinaisons.
3. **Limite par adresse IP.** `throttle:10,1` sur la route : 10 essais par minute au maximum depuis un même appareil, tous comptes confondus. Ça gêne celui qui essaierait « 135790 » sur des milliers de numéros différents.
4. **PIN trop faciles refusés.** 111111, 123456, 987654, 121212, 123123 et la fin de son propre numéro. Ce sont les premiers qu'un voleur essaierait.
5. **Même message d'erreur** pour un numéro inconnu et pour un mauvais PIN (« Numéro ou code PIN incorrect »). Sinon, un curieux pourrait savoir qui a un compte Alodo.

---

## 3. Fichier par fichier

### Base de données

**`database/migrations/2026_12_20_000001_add_pin_and_drop_sms.php`**
- Ajoute à `users` : `pin_hash` (l'empreinte du PIN), `pin_set_at` (date de choix), `pin_failed_attempts` (erreurs de suite), `pin_locked_until` (fin du blocage).
- Supprime les tables `sms_messages` et `sms_credits` du lot 11. Elles étaient vides : aucun fournisseur SMS n'a jamais été branché.
- La méthode `down()` sait tout remettre (recrée les deux tables vides), au cas où on reviendrait en arrière avec `php artisan migrate:rollback`.

Pour ta base PostgreSQL, il suffit de lancer `php artisan migrate`. Aucune donnée n'est perdue.

### Le cœur : `app/Services/Auth/PinService.php`

C'est la seule classe qui touche au PIN. Ses méthodes :

- `attempt($user, $pin)` vérifie un PIN et renvoie un `PinResult` : `Valid`, `Invalid`, `Locked` ou `NotSet`.
  - Elle travaille dans une **transaction avec `lockForUpdate()`**. Pourquoi ? Si un robot envoie 20 essais exactement en même temps, sans verrou ils liraient tous « 0 erreur » avant que le compteur ne monte. Le verrou les fait passer un par un.
  - Un bon PIN remet le compteur à zéro.
- `set($user, $pin)` enregistre un nouveau PIN (haché) et efface erreurs et blocage.
- `weakness($pin, $phone)` renvoie la raison du refus d'un PIN trop facile, ou `null` s'il est accepté. Elle est `static` car elle n'a besoin de rien d'autre que ses deux paramètres.
- `attemptsLeft()` et `lockedMinutes()` servent aux messages d'erreur (« Il vous reste 4 essais »).

**`app/Services/Auth/PinResult.php`** : un `enum` PHP. Plutôt que de renvoyer `true`/`false` (qui ne dit pas *pourquoi* ça a échoué), on renvoie un cas précis. Le contrôleur fait ensuite un `match` dessus pour choisir le bon message.

### Les contrôleurs

**`app/Http/Controllers/Auth/LoginController.php`**, réécrit :
- `create()` / `store()` : le formulaire habituel, numéro + PIN. Après un bon PIN : `Auth::login($user, remember: true)` puis `session()->regenerate()` (nouvel identifiant de session, contre le vol de session).
- `createCode()` / `storeCode()` : l'ancien formulaire « recevoir un code », déplacé sur `/connexion/code`. Le paramètre `?oubli=1` signale un PIN oublié ; on le garde en session (`forgot_pin`).

**`app/Http/Controllers/Auth/VerifyCodeController.php`** : seule la fin de `logIn()` change. Après un code reçu :
- on note `pin_reset_ok` en session : le code vient de prouver l'identité, donc la personne pourra choisir un PIN **sans taper l'ancien** ;
- si elle n'a pas de PIN, ou si elle vient de « Code PIN oublié », on l'envoie sur la page du PIN ; sinon au tableau de bord.

**`app/Http/Controllers/PinController.php`**, nouveau : la page « Créer / Changer mon code PIN ».
- Règle `confirmed` : Laravel vérifie que `pin_confirmation` est identique à `pin`. On tape deux fois pour éviter une faute de frappe qui bloquerait le compte.
- L'ancien PIN est demandé quand on en a déjà un, **sauf** juste après un code reçu. Pourquoi demander l'ancien ? Pour qu'une personne qui emprunte un téléphone déjà connecté ne puisse pas changer le PIN en douce.
- Le journal (`AuditLogger`) note `pin.created` ou `pin.changed`, jamais le PIN lui-même.

**Pourquoi pas un middleware qui force le choix du PIN partout ?** On aurait pu bloquer toutes les pages tant que le PIN n'existe pas. Mais ça aurait obligé à modifier des centaines de tests existants, et un ancien compte resterait de toute façon connecté 30 jours. On redirige donc vers la page du PIN juste après la connexion par code, et le profil rappelle « Pas encore de code PIN : créez-le ».

### Les formulaires et pages

- **`app/Http/Requests/PinLoginRequest.php`** : la validation du formulaire de connexion. `digits:6` accepte exactement 6 chiffres, rien d'autre.
- **`resources/views/auth/login.blade.php`** : numéro + PIN. Le champ PIN est `type="password"` (chiffres masqués) avec `inputmode="numeric"` (le téléphone affiche le pavé numérique) et `autocomplete="current-password"` (le gestionnaire de mots de passe du téléphone peut le retenir). Liens « Code PIN oublié ? » et « Recevoir un code ».
- **`resources/views/auth/code.blade.php`** : nouveau, « Recevoir un code » ou « Code PIN oublié », avec le choix WhatsApp / e-mail.
- **`resources/views/pin/edit.blade.php`** : nouveau, créer ou changer le PIN. `autocomplete="new-password"` dit au téléphone de proposer d'enregistrer ce nouveau code.
- **`resources/views/profile/edit.blade.php`** : une carte « Code PIN » avec « Créer » ou « Changer ».
- **`routes/web.php`** : `/connexion/code` (invités) et `/profil/code-pin` (connectés). Les deux routes SMS sont supprimées.

### Le SMS, retiré partout

- Supprimés : `app/Services/Sms/` (SmsSender, LogSmsSender, SmsBudget, SmsUnavailable), les modèles `SmsMessage` et `SmsCredit`.
- `LoginChannel` : le cas `Sms` disparaît. Le canal par défaut de secours devient l'e-mail.
- `OtpService` : plus de branche SMS, plus de dépendance à `SmsBudget`.
- `ReminderController` + `reminders/index` : plus de bouton « Envoyer par SMS » ni de compteur SMS. Le partage WhatsApp reste.
- `SubscriptionController` + `subscriptions/show` : plus de section « SMS du groupe » ni de packs.
- `AdminController` + `admin/group` : plus de « Ajouter un pack de SMS ».
- `AppServiceProvider` : plus de branchement `SmsSender`.
- `config/alodo.php` : la section `sms` est supprimée. `show_code_in_local` passe dans `otp`, et une nouvelle section `pin` (6 chiffres, 5 essais, 15 minutes).
- `.env.example` et `.env.production.example` : les variables `SMS_*` disparaissent ; `SMS_SHOW_CODE_IN_LOCAL` devient `LOGIN_SHOW_CODE_IN_LOCAL`. Aucun secret n'y est ajouté.
- Les libellés `reminder.sms` et `sms.pack_added` restent dans `AuditLabel` : le journal d'actions doit pouvoir relire l'historique, même ancien.
- Textes du site vitrine (accueil, FAQ) : « reçu par SMS » devient « reçu sur WhatsApp ou de vive voix ».

### Données de démo

**`database/seeders/DatabaseSeeder.php`** : Afi (01 97 00 00 01) a le PIN de démo `135790`, pour se connecter tout de suite en local. Ce seeder ne tourne jamais en production.

---

## 4. Les tests

- **`tests/Fakes/FakeWhatsAppSender.php`** remplace le faux SMS : il garde les codes en mémoire pour que les tests puissent les lire.
- **`tests/Feature/Auth/PinTest.php`** (15 tests) : bon PIN sans aucun message, PIN haché, essais restants, même message pour un numéro inconnu, blocage de 15 minutes puis déblocage (`$this->travel(16)->minutes()` fait avancer l'horloge), compteur remis à zéro, première connexion puis création du PIN, saisies différentes, PIN trop faciles, 6 chiffres exactement, changement avec l'ancien PIN, PIN oublié sans l'ancien, profil.
- **`LoginChannelsTest`** : un test vérifie que le SMS a complètement disparu (canal, routes, tables, config).
- `AuthenticationTest` et `OtpServiceTest` passent du faux SMS au faux WhatsApp. `SmsBudgetTest` est supprimé.

Résultat : **253 tests au vert**.

---

## 5. Ce que tu dois faire

1. Fusionner la PR, puis `git pull` sur ta machine.
2. `php artisan migrate` (ajoute les colonnes du PIN, supprime les tables SMS vides).
3. Dans ton `.env` local : remplacer `SMS_SHOW_CODE_IN_LOCAL=true` par `LOGIN_SHOW_CODE_IN_LOCAL=true`, et effacer les autres lignes `SMS_*`.
4. Te connecter avec « Recevoir un code », puis choisir ton PIN.
