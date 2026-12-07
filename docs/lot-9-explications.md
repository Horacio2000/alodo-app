# Lot 9 expliqué : paiement FedaPay et abonnements gérés à la main

Tu n'as pas encore de numéro marchand. Ce lot prépare donc deux choses en parallèle :

1. **Le paiement en ligne par FedaPay**, codé et testé en **mode test (sandbox)** : de l'argent fictif, aucun compte validé nécessaire. Le jour où ton compte FedaPay réel est validé, il suffit de changer deux lignes dans le `.env` du serveur.
2. **La gestion à la main depuis l'espace admin**, comme tu l'as demandé : tu actives ou désactives l'abonnement d'un groupe toi-même (payé en espèces, offert pour le pilote, paiement contesté…).

Lis ce document avec le code ouvert à côté dans VS Code.

## 1. Pourquoi FedaPay ?

FedaPay est un **agrégateur** béninois : il encaisse MTN Mobile Money et Moov Money pour toi, et te reverse l'argent. Tu n'as pas besoin de ton propre numéro marchand chez chaque opérateur. Pour passer en réel, FedaPay demande des documents (IFU, registre de commerce…) : vérifie leurs conditions sur leur site.

J'ai lu la documentation à jour (docs.fedapay.com) et le kit PHP officiel de FedaPay sur GitHub avant d'écrire le code.

## 2. Créer ton compte de test (sandbox), pas à pas

1. Va sur **https://sandbox.fedapay.com** et crée un compte (e-mail et mot de passe). Valide ton e-mail avec le lien reçu.
2. Dans le tableau de bord, ouvre le menu **API**. Tu y vois deux clés :
   - la **clé publique** (`pk_sandbox_…`) : on n'en a pas besoin ;
   - la **clé secrète** (`sk_sandbox_…`) : c'est elle qu'Alodo utilise. **Ne la montre à personne** et ne la mets jamais dans Git.
3. Dans ton fichier `.env` (sur ton PC, jamais `.env.example`) :

   ```
   PAYMENT_GATEWAY=fedapay
   FEDAPAY_ENVIRONMENT=sandbox
   FEDAPAY_SECRET_KEY=sk_sandbox_ta_cle
   ```

4. Relance `php artisan serve`, connecte-toi en président, ouvre **Abonnement** et clique « Payer par Mobile Money ». Tu arrives sur la page de paiement de FedaPay.
5. Pour simuler un paiement **réussi**, utilise le numéro de test **64000001** (ou 66000001). Tout autre numéro simule un paiement **refusé**.
6. FedaPay te renvoie sur Alodo, qui redemande le statut à FedaPay et active l'abonnement.

**Le webhook** (facultatif sur ton PC) : FedaPay doit pouvoir joindre ton serveur sur Internet en HTTPS, donc ça ne marche pas avec `localhost`. Sur le serveur, dans le tableau de bord FedaPay, menu **Webhooks** → « Ajouter un webhook » :
- adresse : `https://TON-DOMAINE/api/webhooks/mobile-money/fedapay` ;
- événements : au minimum `transaction.approved`, `transaction.declined`, `transaction.canceled` ;
- puis copie le **secret du webhook** (« Click to reveal ») dans `FEDAPAY_WEBHOOK_SECRET` du `.env`.

**Pour passer en réel plus tard :** crée ton compte sur https://live.fedapay.com, fais valider tes documents, et mets dans le `.env` du serveur `FEDAPAY_ENVIRONMENT=live` avec la clé secrète `sk_live_…` et le secret du webhook réel.

## 3. Le parcours d'un paiement

```
Président ── « Payer » ──> Alodo ── POST /transactions ──────────> FedaPay   (crée la transaction, renvoie son id)
                           Alodo ── POST /transactions/{id}/token ─> FedaPay   (renvoie l'adresse de sa page de paiement)
Président <── redirection vers la page FedaPay ── il paie avec son téléphone
Président ── retour sur /abonnement/retour/{référence} ──> Alodo ── GET /transactions/{id} ──> FedaPay (vrai statut)
                                              en parallèle : FedaPay ── webhook signé ──> Alodo (même vérification)
```

### 3.1 `app/Services/Payments/FedaPayGateway.php`

C'est la seule classe qui connaît FedaPay. Elle appelle l'API directement avec le client HTTP de Laravel (`Http::`). Pas besoin du paquet officiel : l'API est simple, et `Http::fake()` permet de tout tester sans Internet.

- `createTransaction()` : crée la transaction (montant, devise `XOF` = franc CFA, adresse de retour), puis demande l'adresse de la page de paiement. On garde l'**identifiant FedaPay** de la transaction, c'est avec lui qu'on revérifie le statut.
- `fetchStatus()` : redemande le statut à FedaPay et le traduit : `approved` ou `transferred` donnent « payé », `declined`, `canceled`, `expired` ou `refunded` donnent « refusé », et tout le reste « en attente ». Garde-fou en plus : si le montant chez FedaPay n'est pas celui de l'abonnement, on refuse.
- `verifyWebhookSignature()` : voir 3.3.
- `api()` : l'adresse (sandbox ou réel), la clé secrète dans l'en-tête `Authorization: Bearer …`, un délai maximum de 20 secondes. **Pas de nouvel essai automatique** : renvoyer une demande de création pourrait créer deux transactions. Et le **mode test est refusé en production**, sinon un faux paiement activerait un vrai abonnement.

### 3.2 On ne croit jamais l'adresse de retour

FedaPay renvoie le président sur `/abonnement/retour/{référence}?id=…&status=approved`. Mais n'importe qui peut taper `status=approved` dans la barre d'adresse ! Donc `SubscriptionController::return()` **ignore** ce `status` et redemande le vrai statut à FedaPay. Un test vérifie exactement ce cas : l'adresse dit « approved », FedaPay dit « declined », et l'abonnement n'est pas activé.

### 3.3 Le webhook signé : `app/Http/Controllers/Webhooks/MobileMoneyWebhookController.php`

**Pourquoi un webhook ?** Si le président paie puis ferme son navigateur, ou perd le réseau avant de revenir sur Alodo, la page de retour n'est jamais ouverte. Le webhook, lui, arrive de serveur à serveur.

**La signature.** L'adresse du webhook est publique : n'importe qui pourrait l'appeler. FedaPay ajoute donc l'en-tête `X-FEDAPAY-SIGNATURE: t=1733580000,s=5f3a…`, où :
- `t` est l'heure d'envoi ;
- `s` = HMAC-SHA256(`t` + `.` + corps exact du message, **secret du webhook**).

Le HMAC est une « empreinte » qu'on ne peut calculer que si on connaît le secret. On refait le calcul et on compare avec `hash_equals` : cette fonction compare en temps constant, pour ne pas laisser deviner la signature caractère par caractère. On refuse aussi un message de plus de 5 minutes, pour qu'un message intercepté ne puisse pas être « rejoué ». On signe le **corps brut** (`$request->getContent()`), pas un JSON re-fabriqué : un seul espace de différence changerait l'empreinte.

Ensuite :
1. on retrouve l'abonnement grâce à l'identifiant FedaPay ;
2. on appelle `confirm()`, qui **redemande le statut à FedaPay** : même un message bien signé n'est pas cru sur parole ;
3. un événement qui ne nous concerne pas reçoit quand même une réponse 200. Sinon, FedaPay réessaierait pendant des heures, puis désactiverait le webhook.

### 3.4 `confirm()` reste idempotent

Dans `app/Services/Subscriptions/SubscriptionService.php`, la page de retour et le webhook peuvent arriver tous les deux, dans n'importe quel ordre. `confirm()` verrouille la ligne (`lockForUpdate`) et ne fait rien si elle est déjà payée : un abonnement n'est jamais prolongé deux fois. Un test envoie le même webhook deux fois.

Nouveauté : une ligne « echouee » peut encore devenir « payee ». Chez FedaPay, un paiement refusé peut être retenté sur la même page, et le webhook arrive parfois après la page de retour.

### 3.5 Le contrat `PaymentGateway` a changé

`app/Services/Payments/PaymentGateway.php` reçoit maintenant l'objet `Subscription` entier : FedaPay a besoin du montant, du nom du groupe et de son propre identifiant. `createTransaction()` renvoie un petit objet `Checkout` (adresse de la page + identifiant de la transaction). `SimulationGateway` a été adapté. `SubscriptionService::gateway()` choisit l'agrégateur : celui du `.env` pour un nouveau paiement, et **celui qui a servi** pour vérifier un paiement déjà commencé.

## 4. Gérer les abonnements à la main (ta demande)

### 4.1 Le mode « manuel »

Nouvelle valeur `PAYMENT_GATEWAY=manuel`. Le président ne voit plus de bouton de paiement : il voit « Le paiement en ligne n'est pas encore ouvert. Contactez l'équipe Alodo ». C'est la valeur prévue en production pendant le pilote (`.env.production.example`).

### 4.2 L'écran admin : `/admin/groupes/{id}`

Dans **Admin → Groupes**, le nom de chaque groupe est maintenant un lien vers sa fiche (`resources/views/admin/group.blade.php`). Tu y trouves :
- **Activer / Prolonger** : durée (1 à 24 mois), montant reçu (0 si offert), une note (« payé en espèces », « offert pour le pilote »). Les mois s'ajoutent après l'abonnement en cours, exactement comme un paiement en ligne.
- **Désactiver** : avec un motif obligatoire. L'abonnement en cours et les mois payés d'avance s'arrêtent aujourd'hui.
- **L'historique** : chaque abonnement, comment il a été activé et par qui. Les abonnements désactivés restent **barrés**, avec le motif.

Le code est dans `SubscriptionService::activateManually()` et `deactivate()`, appelés par `AdminController`. Comme pour le journal des opérations, **on ne supprime rien** : une désactivation passe la ligne au statut `annulee`, avec la date, l'auteur et le motif. Les deux actions sont écrites dans le journal (`subscription.activated`, `subscription.deactivated`) et apparaissent dans les dernières actions du tableau de bord admin.

### 4.3 La base : `database/migrations/2026_12_09_000001_…`

Nouvelles colonnes dans `subscriptions` : `provider_transaction_id` (l'identifiant FedaPay), `note`, et `cancelled_at`, `cancelled_by`, `cancellation_reason` pour la désactivation. **Lance `php artisan migrate`** après avoir récupéré le code.

## 5. Le mystère de l'échec GitHub, résolu

Au lot 8, je t'avais dit que l'échec des tests sur GitHub après le lot 7 était « probablement passager ». En relançant les tests, j'ai trouvé la vraie cause. Le test des données de démo (`DemoSeederTest`) échouait **une fois sur six environ**, au hasard :
- le seeder tire l'ordre des tours **au hasard**, puis verse le premier tour ;
- au lot 7, j'avais activé la retenue sur la cagnotte (RM-09) dans la démo ;
- si le tirage donnait le premier tour à Rachida (qui n'a rien payé), la retenue réglait son retard. Elle n'apparaissait plus dans les rappels, et le test échouait.

Correction dans `database/seeders/DatabaseSeeder.php` : la retenue est activée **après** le premier versement. J'ai relancé ce test 15 fois de suite sans échec. Leçon utile : un test qui dépend du hasard doit soit fixer le hasard, soit vérifier quelque chose de vrai quel que soit le tirage.

## 6. Les tests (206 au total, 15 nouveaux)

`tests/Feature/FedaPayTest.php` (avec `Http::fake()`, donc sans Internet) :
- le président est envoyé sur la page FedaPay, avec la bonne clé, le bon montant, la devise XOF et l'adresse de retour ;
- au retour, on redemande le statut à FedaPay sans croire l'adresse ;
- un paiement approuvé active l'abonnement ;
- un montant différent chez FedaPay n'active rien ;
- le webhook signé active l'abonnement une seule fois, même reçu deux fois ;
- un webhook mal signé, trop vieux ou sans signature est refusé ;
- un webhook inconnu est ignoré poliment (réponse 200) ;
- FedaPay injoignable : message simple, rien n'est activé ;
- le mode test est refusé en production.

`tests/Feature/ManualSubscriptionTest.php` :
- l'admin active un abonnement offert, et le président le voit ;
- activer encore prolonge à la suite ;
- désactiver demande un motif, garde la ligne barrée et remet le groupe sans abonnement ;
- désactiver sans abonnement en cours est refusé ;
- seul un administrateur peut le faire ;
- en mode manuel, le président ne voit pas de paiement en ligne.

## 7. Ce qui reste

- **Créer ton compte sandbox** (partie 2) et essayer un paiement avec le numéro 64000001. Le code suit la documentation, mais je n'ai pas pu faire un vrai appel au sandbox sans clé. S'il y a une surprise (format de réponse, nom d'un champ), envoie-moi le message d'erreur et je corrige.
- **Fournisseur SMS** : toujours le seul bloquant pour le pilote.
- Prix de l'abonnement et règle à l'expiration : toujours à trancher.
