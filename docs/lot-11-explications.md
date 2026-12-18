# Lot 11 : lancer Alodo sans budget SMS

Ce document explique le lot 11 fichier par fichier, avec le « pourquoi » de chaque choix.
Branche : `feat/sans-budget-sms`. Les specs modifiées sont dans `docs/specs-v1.5-messagerie.md`.

---

## 1. L'idée en une phrase

Chaque message passe par le moyen le moins cher qui marche, et le SMS ne sert qu'en dernier recours,
avec des plafonds stricts.

| Besoin | Avant | Maintenant |
|---|---|---|
| Code de connexion | SMS (payé par Alodo, sans limite) | WhatsApp ou e-mail, SMS en secours plafonné |
| Rappel de retard | lien WhatsApp individuel | idem, plus un message pour tout le groupe, et un SMS payant pour qui n'a pas WhatsApp |
| Alerte « retards du jour », fin d'abonnement | rien | cloche dans l'app et notification sur le téléphone |

### Les vrais coûts (soyons honnêtes)

- **WhatsApp n'est pas gratuit pour les codes.** Meta facture les messages « authentification »
  environ 0,004 dollar chacun dans la zone « Reste de l'Afrique », soit **2 à 3 FCFA par code**.
  C'est beaucoup moins qu'un SMS, mais ce n'est pas zéro.
- **L'e-mail est gratuit** avec une offre gratuite (par exemple Brevo : 300 e-mails par jour).
- **Les liens wa.me** (rappels, reçus) sont gratuits : c'est le téléphone du trésorier qui envoie le message.
- **Les notifications push** sont gratuites et illimitées.
- **Le SMS** reste le plus cher. Il est plafonné à 50 par mois pour la plateforme, et payé par les groupes pour les rappels.

---

## 2. La base de données

### `database/migrations/2026_12_18_000001_create_messaging_tables.php`

Une migration = un fichier qui décrit un changement de tables. On l'applique avec :

```powershell
php artisan migrate
```

Surtout **pas** `migrate:fresh`, qui efface toutes les données.

Ce qu'elle ajoute :

- **`otp_codes.channel`** : par où le code est parti (`whatsapp`, `email`, `sms`). Valeur par défaut `sms`,
  pour que les anciens codes restent valides.
- **`otp_codes.link_token_hash`** : l'empreinte du jeton du lien magique. On garde l'empreinte (hash), jamais le jeton :
  si la base fuit, personne ne peut s'en servir. C'est la même idée que pour les mots de passe.
- **`sms_messages`** : une ligne par SMS envoyé. Elle sert de compteur : « combien de SMS ce mois-ci ? »
  devient un simple `count()`. `source` dit qui paie : `inclus` (quota de l'abonnement), `pack` (crédits achetés)
  ou `plateforme` (codes de secours payés par Alodo). Les deux index accélèrent ces comptages.
- **`sms_credits`** : les packs ajoutés par l'administrateur (combien de SMS, combien payé, référence unique).
- **`push_subscriptions`** : les téléphones qui acceptent les notifications. `endpoint` est unique,
  pour qu'un même téléphone ne soit pas enregistré deux fois.
- **`notifications`** : la table standard de Laravel pour les notifications dans l'app.

---

## 3. La configuration

### `config/alodo.php`

- **`login.channels`** : la liste des moyens de connexion, dans l'ordre d'affichage, lue depuis `LOGIN_CHANNELS`.
  Pourquoi une variable ? Tant que le compte WhatsApp Business n'est pas prêt, on retire `whatsapp` sans toucher au code.
- **`whatsapp.driver`** : `log` (développement : le message va dans les logs) ou `cloud` (vrai envoi par Meta).
  Même principe que `SMS_DRIVER` : on change de comportement avec une variable.
- **`sms.platform_monthly_cap`** : 50 SMS de secours par mois pour toute la plateforme.
- **`sms.groups`** : 20 SMS inclus par mois pour un groupe abonné, 200 au maximum par groupe et par mois,
  et la liste des packs (50 SMS = 1 500 FCFA, 150 SMS = 4 000 FCFA). **Ces prix sont provisoires** :
  ajustez-les quand vous connaîtrez le tarif de votre fournisseur SMS.
- **`notifications.daily_at`** : l'heure des notifications du matin (08:00).

### `config/services.php`

Les réglages des services externes : jeton et numéro WhatsApp, version de l'API de Meta (`v23.0`),
nom du modèle de message, et les clés VAPID des notifications push.
Les valeurs viennent de `.env` : le code ne contient aucun secret.

### `.env.example` et `.env.production.example`

Toutes les nouvelles variables, **vides** pour les secrets (`WHATSAPP_TOKEN=`, `VAPID_PRIVATE_KEY=`, `MAIL_PASSWORD=`).
`tests/Feature/ProductionReadinessTest.php` vérifie qu'elles restent vides : si quelqu'un y colle une vraie clé, le test échoue.

En production, `LOGIN_CHANNELS=email` au départ : c'est le seul moyen qui marche sans compte Meta ni fournisseur SMS.
On ajoute `whatsapp`, puis `sms`, quand ils sont prêts.

---

## 4. La connexion

### `app/Enums/LoginChannel.php`

Un **enum** est une liste fermée de valeurs : ici `WhatsApp`, `Email`, `Sms`. Avantage : impossible d'écrire
`"whatsap"` par erreur, PHP refuse.

- `label()` et `hint()` donnent le texte affiché (« WhatsApp », « Recommandé : le code arrive dans WhatsApp… »).
- `enabled()` lit la configuration ; `default()` renvoie le premier moyen activé.
- `availableFor($user)` retire l'e-mail si la personne n'a pas d'adresse.

### `app/Services/WhatsApp/`

- **`WhatsAppSender.php`** : une **interface**, c'est-à-dire un contrat : « je sais envoyer un code ».
  Le reste de l'app ne connaît que ce contrat.
- **`LogWhatsAppSender.php`** : la version de développement, qui écrit dans les logs.
- **`CloudWhatsAppSender.php`** : la vraie version. Elle appelle
  `https://graph.facebook.com/v23.0/{numéro}/messages` avec le modèle d'authentification de Meta :
  le code dans le texte, et le même code dans le bouton « copier ».
  En cas d'erreur (pas configuré, réseau coupé, réponse refusée), elle lance `WhatsAppUnavailable`.
  Elle écrit l'erreur dans les logs, **jamais le code** (un code dans les logs = une porte ouverte).
- **`WhatsAppUnavailable.php`** : l'erreur « WhatsApp n'a pas pu envoyer ». Le contrôleur l'attrape
  et propose un autre moyen.

### `app/Providers/AppServiceProvider.php`

C'est ici qu'on dit à Laravel quelle version utiliser : `cloud` → `CloudWhatsAppSender`, sinon `LogWhatsAppSender`.
On appelle ça « lier une interface à une implémentation ». Dans les tests, on remplace par un faux.

### `app/Mail/LoginCodeMail.php` et `resources/views/mail/login-code*.blade.php`

L'e-mail contient le code, et pour un compte existant, un bouton « Me connecter » (le lien magique).
Il y a deux versions : HTML (styles écrits directement dans les balises, car beaucoup de messageries ignorent le CSS)
et texte brut (pour les messageries simples, et contre les filtres anti-spam).

### `app/Services/Auth/OtpService.php` (réécrit)

Le cœur de la connexion.

- **`send($phone, $channel, $email)`** :
  1. vérifie la limite (3 codes en 10 minutes par numéro, **tous moyens confondus**, sinon on contournerait la limite
     en changeant de moyen) ;
  2. crée le code, le stocke haché, avec le moyen choisi ;
  3. pour l'e-mail d'un compte existant, crée aussi un jeton de 40 caractères pour le lien magique ;
  4. envoie par WhatsApp, par e-mail ou par SMS (via `SmsBudget`, qui applique le plafond).
- **`magicLink()`** : fabrique un lien **signé** avec `URL::temporarySignedRoute`. Laravel ajoute une signature
  calculée avec la clé secrète de l'app : si quelqu'un modifie un seul caractère du lien, la signature ne correspond plus
  et Laravel répond 403. Le lien expire au bout de 10 minutes.
- **`consumeLink($otpId, $token)`** : vérifie que le code n'est ni utilisé ni expiré, que le jeton correspond à l'empreinte,
  puis le marque utilisé. Un lien ne sert qu'une fois.

### Pourquoi une page intermédiaire pour le lien magique ?

`resources/views/auth/link.blade.php` affiche un bouton « Me connecter » au lieu de connecter directement.
Raison : Gmail, Outlook et les antivirus **ouvrent les liens des e-mails** pour vérifier qu'ils ne sont pas dangereux.
Si l'ouverture (GET) connectait, le robot consommerait le lien avant la personne. Le bouton envoie un POST,
que les robots ne font pas.

### Les contrôleurs (`app/Http/Controllers/Auth/`)

- **`LoginController`** : refuse l'e-mail si le compte n'a pas d'adresse, avec un message qui dit quoi faire.
- **`RegisterController`** : garde aussi l'e-mail en session, pour l'enregistrer à la création du compte.
- **`SendsLoginCode`** : un **trait** (morceau de code partagé entre classes). Il envoie le code et transforme
  chaque erreur en message clair : trop de demandes, plafond SMS atteint, WhatsApp en panne.
- **`VerifyCodeController`** : la page du code propose « Recevoir le code autrement » ; `showLink` et `consumeLink`
  gèrent le lien magique.

### Les requêtes (`app/Http/Requests/`)

`Rule::enum(LoginChannel::class)->only(LoginChannel::enabled())` : le serveur refuse un moyen désactivé, même si
quelqu'un modifie le formulaire. **Ne jamais faire confiance à ce qui vient du navigateur.**
À l'inscription, l'e-mail est `required_if:channel,email` : obligatoire seulement si on veut le code par e-mail.

### Les routes (`routes/web.php`)

- `GET /connexion/lien/{otp}` avec le middleware `signed` (vérifie la signature) et `throttle:10,1`
  (10 essais par minute au maximum).
- `POST /connexion/lien` pour consommer le lien.

### Les vues

- **`components/channel-choice.blade.php`** : les trois cartes de choix. La carte cochée devient rouge clair grâce à
  `has-[:checked]:` de Tailwind (« si cette carte contient un bouton coché »), sans JavaScript.
- **`auth/login`, `auth/register`, `auth/verify`** : le choix du moyen, le champ e-mail facultatif, le renvoi par un autre moyen.
- **`profile/edit`** : on peut ajouter son e-mail plus tard.

---

## 5. Les SMS : le budget

### `app/Services/Sms/SmsBudget.php`

C'est le « portier » des SMS : aucun SMS ne part sans passer par lui.

**Côté plateforme (codes de secours) :** `sendLoginCode()` compte les SMS du mois. S'il y en a déjà 50, il refuse
avec `SmsUnavailable`. Sinon il **enregistre d'abord** le SMS, puis l'envoie.

**Côté groupe (rappels) :** `sendForGroup()` :
1. refuse si le groupe n'a pas d'abonnement en cours (offre gratuite = 0 SMS) ;
2. refuse si le plafond du mois (200) est atteint, même s'il reste des crédits ;
3. prend d'abord le quota inclus (20), puis les crédits de packs ;
4. enregistre, puis envoie.

**Pourquoi des verrous ?** Imaginez deux trésoriers qui cliquent « Envoyer par SMS » à la même seconde, avec 1 SMS restant.
Sans verrou, les deux lisent « 1 restant » et les deux envoient : on dépasse. Avec `lockForUpdate()` sur le groupe
(dans une transaction), le second attend que le premier ait fini, puis lit « 0 restant ». Pour la plateforme,
`Cache::lock('sms-plateforme')` joue le même rôle.

**Pourquoi enregistrer avant d'envoyer ?** Si l'envoi plante après coup, au pire on a compté un SMS de trop.
L'inverse (envoyer puis compter) pourrait laisser partir des SMS jamais comptés.

`summary()` renvoie ce qu'affichent les pages : inclus restants, crédits de packs, envoyés ce mois-ci, plafond, disponibles.

### `app/Models/SmsMessage.php`, `SmsCredit.php`

Les modèles des deux tables. `SmsMessage` n'a pas de `updated_at` : un SMS envoyé ne change plus.
Les constantes (`SOURCE_PACK`…) évitent de taper les mêmes chaînes partout.

### Les packs : ajoutés à la main par l'administrateur

Alodo n'a pas encore de numéro marchand. Donc, comme pour les abonnements manuels :
1. le président clique sur un pack dans la page Abonnement : WhatsApp s'ouvre avec un message prêt pour Alodo ;
2. il paie par Mobile Money ;
3. l'administrateur ajoute le pack dans `/admin`, page du groupe, section SMS (`AdminController::addSmsPack`).
   L'action est inscrite au journal (`sms.pack_added`).

---

## 6. Les rappels

### `app/Http/Controllers/ReminderController.php`

- **`groupMessage()`** fabrique le message pour le groupe WhatsApp. **Il ne contient ni noms ni montants**,
  seulement « 3 membres ont un retard ». Raison : un groupe WhatsApp est lu par tout le monde ; afficher qui doit quoi
  serait humiliant et contraire à la confidentialité. Chacun voit son montant dans son lien Alodo personnel.
- **`sendSms()`** : vérifie que l'utilisateur est président ou trésorier, que le membre est bien de ce groupe et actif,
  qu'il a vraiment une dette, puis passe par `SmsBudget`. L'envoi est inscrit au journal (`reminder.sms`).

### `resources/views/reminders/index.blade.php`

La carte « Rappel au groupe WhatsApp » en haut, la ligne « SMS disponibles ce mois-ci », et le bouton
« Envoyer par SMS (1 SMS) » seulement s'il reste des SMS.

### `subscriptions/show.blade.php` et `admin/group.blade.php`

La section « SMS du groupe » : quota, crédits, plafond, packs à commander. Côté admin : historique des packs
et formulaire d'ajout.

---

## 7. Les notifications

### Deux canaux, tous les deux gratuits

- **`database`** : la notification est rangée dans la table `notifications` et s'affiche dans la cloche.
- **`WebPushChannel`** : elle arrive aussi sur le téléphone, même quand Alodo est fermé.

### `app/Notifications/AlodoNotification.php`

Une classe **abstraite** (un modèle à compléter) : chaque notification fournit un titre, un texte et un lien.
`via()` choisit les deux canaux ; `toArray()` dit quoi ranger en base ; `toWebPush()` dit quoi envoyer au téléphone.

### `LateMembersDigest.php` et `SubscriptionEndingSoon.php`

- « Tontine du lundi : 3 membres en retard. 29 000 FCFA à récupérer » → au président et au trésorier, lien vers les rappels.
- « Abonnement de Tontine du lundi : il se termine dans 7 jours » → au président, lien vers l'abonnement.

### `app/Notifications/Channels/WebPushChannel.php`

Comment marche le push :
1. le téléphone donne à Alodo une adresse (endpoint) chez le service push de son navigateur
   (Google pour Chrome, Apple pour Safari…) et deux clés de chiffrement ;
2. pour notifier, Alodo envoie le message chiffré à cette adresse, avec sa signature **VAPID** ;
3. le service push le transmet au téléphone.

La bibliothèque `minishlink/web-push` fait le chiffrement. Si le service répond « abonnement expiré »
(application désinstallée, permission retirée), on supprime la ligne : inutile de réessayer.

### Les clés VAPID

VAPID = une paire de clés qui prouve que c'est bien Alodo qui envoie. On la crée **une seule fois** :

```powershell
php artisan alodo:vapid
```

puis on copie les deux lignes affichées dans `.env`. Si vous changez de clés plus tard, chaque téléphone devra
réactiver les notifications.

Sous Windows, PHP ne trouve pas toujours sa configuration OpenSSL. La commande l'explique et donne la solution :

```powershell
$env:OPENSSL_CONF = "C:\chemin\vers\php\extras\ssl\openssl.cnf"
```

Sans clés, tout le reste marche : la cloche s'affiche, seul le bouton « Activer les notifications » est caché.

### `app/Services/Notifications/DailyNotifications.php` et `routes/console.php`

La commande `php artisan alodo:notifications` parcourt les groupes, calcule les retards avec `MemberLedger`
(le même calcul que partout ailleurs) et envoie les notifications. Les groupes sont lus par paquets de 100
(`chunkById`) pour ne pas charger toute la base en mémoire.
L'alerte d'abonnement part seulement à 7, 3, 1 et 0 jour(s) : pas tous les jours, sinon on la noie.

`Schedule::command(...)->dailyAt('08:00')` la lance chaque matin. Il faut que le planificateur tourne sur le serveur
(la tâche cron `php artisan schedule:run`, déjà en place depuis les pénalités automatiques).

### `NotificationController`, la cloche et la page

- **La cloche** (`components/layout.blade.php`) affiche le nombre de non lues (« 9+ » au-delà).
  Sur mobile, « Déconnexion » devient une icône pour laisser la place.
- **`index`** liste les notifications et les marque lues à l'ouverture.
- **`subscribe`** reçoit l'abonnement push du navigateur. L'adresse doit être en `https`, et `updateOrCreate`
  évite les doublons.

### `resources/js/push.js` et `public/sw.js`

- `push.js` gère le bouton : demander la permission, créer l'abonnement avec la clé publique, l'envoyer au serveur
  (avec le jeton CSRF, comme tout POST dans Laravel).
- `sw.js` (le service worker) reçoit le push et affiche la notification ; l'appui ouvre la bonne page.
  Par sécurité, il n'ouvre que des pages d'Alodo. On a passé `VERSION` à `alodo-v3` pour que les téléphones
  prennent le nouveau service worker.
- Sur iPhone, le push ne marche que si Alodo est **installé sur l'écran d'accueil** (iOS 16.4 ou plus).

---

## 8. Les tests (25 nouveaux, 243 au total)

- **`tests/Feature/Auth/LoginChannelsTest.php`** : WhatsApp par défaut sans SMS ; inscription par e-mail ;
  e-mail obligatoire pour ce moyen ; lien magique à usage unique ; lien modifié refusé (403) ;
  e-mail refusé sans adresse ; panne WhatsApp ; « recevoir autrement » ; plafond SMS de la plateforme ;
  moyen désactivé refusé ; e-mail dans le profil ; appel à l'API de Meta simulé avec `Http::fake` (on vérifie l'adresse,
  le jeton et le contenu, sans rien envoyer pour de vrai) ; erreur de Meta.
- **`tests/Feature/SmsBudgetTest.php`** : message de groupe sans noms ; 0 SMS en gratuit ; quota inclus puis pack puis
  plafond, et retour du quota le mois suivant (`travelTo` fait « voyager dans le temps ») ; droits du trésorier et de l'admin ;
  page Abonnement.
- **`tests/Feature/NotificationsTest.php`** : le résumé va au président et au trésorier, pas aux membres ;
  la cloche puis la lecture ; l'alerte à 7 jours et pas à 5 ; l'abonnement push sans doublon ; adresse non https refusée ;
  bouton visible seulement avec les clés VAPID.

`tests/Feature/Auth/AuthenticationTest.php` force `sms` en premier moyen : ces anciens tests continuent de vérifier
le chemin SMS.

---

## 9. Ce qu'il reste à faire de votre côté

1. **Appliquer la migration** sur votre base : `php artisan migrate` (pas `fresh`).
2. **E-mail** (le plus simple pour démarrer) : créer un compte sur un service d'envoi (Brevo, gratuit), vérifier le domaine,
   remplir `MAIL_*` dans `.env`. Garder `LOGIN_CHANNELS=email`.
3. **WhatsApp**, quand vous voudrez :
   - créer un compte Meta Business et le faire **vérifier** (quelques jours) ;
   - ajouter un numéro dans WhatsApp Business Platform (un numéro qui n'est pas déjà sur l'app WhatsApp) ;
   - créer un modèle de catégorie **Authentification** nommé `alodo_code_connexion`, en français, avec le bouton
     « copier le code », et attendre l'**approbation** de Meta ;
   - remplir `WHATSAPP_TOKEN` (jeton permanent d'un utilisateur système) et `WHATSAPP_PHONE_NUMBER_ID`,
     mettre `WHATSAPP_DRIVER=cloud` et ajouter `whatsapp` à `LOGIN_CHANNELS`.
4. **Notifications push** : `php artisan alodo:vapid`, copier les clés dans `.env`.
5. **Prix des packs** : à confirmer dans `config/alodo.php` quand vous aurez un fournisseur SMS.
6. **Specs** : coller le texte de `docs/specs-v1.5-messagerie.md` dans le document Drive (version 1.5).
