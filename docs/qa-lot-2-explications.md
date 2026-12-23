# QA, lot 2 : ce qui a été corrigé, fichier par fichier

Ce lot traite les 11 problèmes « mineurs » de l'audit (QA-11 à QA-21), plus QA-01 selon ta décision du 21 décembre. Il met aussi Figma à jour.

La méthode ne change pas :
1. j'écris d'abord le test ;
2. je vérifie qu'il échoue ;
3. je corrige, et le test passe.

Branche : `fix/qa-lot-2`.

Les tests sont à deux endroits :
- **`tests/Feature/QaLot2Test.php`** (PHPUnit) pour ce qu'on peut lire dans le HTML ou les calculs ;
- **`tests/e2e/qa-lot-2.spec.js`** (Playwright) pour ce que seul un vrai navigateur voit : le curseur, la mise en page à 360 px.

---

## QA-01 · « En cours » au lieu de « [à remplir] »

**Ta décision.** On lance un pilote avec les premiers groupes sans attendre toutes les informations légales. Ce qui manque s'affiche « En cours ».

### Ce que j'ai fait, selon le type de texte

**Une vraie information qui manque devient « En cours ».** C'est le cas :
- de la forme juridique, de l'adresse, du RCCM et de l'IFU ;
- du directeur de la publication ;
- de l'hébergeur ;
- du téléphone, de l'e-mail et des horaires de contact ;
- de la déclaration APDP.

**Une note de rédaction est simplement retirée.** Ces notes ne s'adressaient pas au visiteur :
- « [Ajouter en fon seulement si…] » ;
- « [Outil à préciser] » ;
- « [À confirmer avec un juriste] » ;
- « [À préciser : parcours de paiement] ».

Afficher « En cours » à leur place n'aurait rien voulu dire.

**Une phrase avec un chiffre inventé est réécrite.**
- Accueil : « en test avec [3] groupes à [Cotonou] » devient « en test avec ses premiers groupes au Bénin ».
- Page Rejoindre : « [Nom du trésorier] vous invite dans [nom du groupe] » devient « Votre trésorier vous invite dans votre groupe sur Alodo ». Les pastilles « [X] membres » sont retirées.

### Les fichiers modifiés
- `resources/views/components/site/en-cours.blade.php` (nouveau) : un petit composant `<x-site.en-cours />`. Le jour où tu as l'information, tu cherches `en-cours` dans `resources/views/site/` et tu remplaces.
- `resources/css/app.css` : la classe `.a-remplir` devient `.en-cours`, avec un fond sable discret et un texte normal.
- Les vues du site concernées : `accueil`, `cgu`, `confidentialite`, `contact`, `faq`, `mentions-legales`, `rejoindre`, `securite` et `tarifs`.

### Le test : `tests/Feature/PlaceholderTextTest.php`
- Il ouvre les 18 pages publiques (9 en français, 9 en fon). Il vérifie qu'il n'y a plus aucun `a-remplir` ni aucun texte entre crochets `[…]` dans le texte visible.
- Il n'est plus « incomplet » : il est **vert et bloquant**. Si quelqu'un remet un crochet par erreur, la CI le signale.

---

## Figma (fichier « Alodo – Fondations »)

J'ai modifié le fichier directement.

- **Variable `rouge`** : elle passe de #D94535 à **#CC3D2E**. Tous les boutons et fonds rouges liés à cette variable changent d'un coup.
- **Nouvelle variable `rouge-logo`** (#D94535). Elle sert au point du logo et aux motifs décoratifs (« le tour », l'animation de chargement), qui n'ont jamais de texte dessus. Comme dans le code avec `--color-rouge-logo`.
- **Textes blancs transparents** :
  - sur le rouge, ils sont maintenant pleins ;
  - sur le fond sombre, ils sont à 60 % minimum.
  - J'en ai corrigé 7 dans les composants (pied de page) et 17 sur la page du site.
- **Pied de page** : « © 2027 [nom de la startup] · Fait à [Cotonou] » devient « © 2026 Alodo. Tous droits réservés. », comme sur le site.

**À vérifier de ton côté.** Les maquettes contiennent encore quelques crochets de rédaction, sur la page « Site – toutes les pages ». Je ne les ai pas touchés : ce sont tes notes de travail.

---

## QA-11 · Le tableau du bilan au clavier

- **`reports/show.blade.php`** : le cadre qui défile reçoit trois attributs.
  - `tabindex="0"` : on peut l'atteindre avec la touche Tab, puis le faire défiler avec les flèches.
  - `role="region"` et `aria-label="Tableau du bilan"` : le lecteur d'écran annonce ce que c'est.
- **Test** : la page du bilan contient bien ces trois attributs.

## QA-12 · Le curseur sur le premier champ en erreur

- **`resources/js/focus-error.js`** (nouveau) : au chargement, s'il existe un champ `aria-invalid="true"`, le curseur y va et la page défile jusqu'à lui.
- Il est appelé depuis `app.js` (l'application) et `site.js` (le site public).
- **`site/contact.blade.php`** : les champs du formulaire de contact n'indiquaient pas qu'ils étaient en erreur. Ils reçoivent maintenant `aria-invalid="true"` et `aria-describedby`. Ce second attribut relie le champ au cadre des erreurs, que le lecteur d'écran lit alors à voix haute.
- **Test (navigateur)** : on envoie le formulaire avec un numéro trop court. Après le rechargement, le champ actif doit être `phone`. Avant la correction, c'était `body`.

## QA-13 · « Aller au contenu » dans l'espace connecté

- **`components/layout.blade.php`** : on ajoute le même lien caché que sur le site. Il n'apparaît qu'avec la touche Tab. `<main>` reçoit `id="contenu"`.
- **Pourquoi ?** Sans ce lien, une personne au clavier doit repasser par la cloche, le profil et la déconnexion sur chaque page avant d'arriver au contenu.

## QA-14 · Le bouton « Annuler » de l'historique

- **Le vrai bug, vu par le test** : à 360 px, le champ « Motif » était écrasé à **34 px** de large. On ne pouvait presque pas écrire dedans.
- **`members/_history.blade.php` et `social-fund/show.blade.php`** :
  - la ligne peut passer à la ligne (`flex-wrap`) ;
  - quand « Annuler » est ouvert, le formulaire prend toute la largeur (`open:basis-full`), sous la ligne ;
  - le champ prend la place restante (`flex-1`).
- **Test (navigateur)** : on ouvre la fiche de Rachida et on déroule « Annuler » sur une pénalité. Le champ doit faire au moins 140 px de large, et rien ne doit dépasser de la carte.

## QA-15 · La page du groupe sur téléphone

- **`groups/show.blade.php`** :
  - « Règles du groupe » : le titre ne rétrécit plus (`shrink-0`), et ce sont les liens Journal, Abonnement et Modifier qui passent dessous ;
  - le nom du membre est seul à pouvoir être coupé (« … ») ; « · 2 mains » reste toujours entier.
- **Test (navigateur)** : il compte les lignes du titre. Avant la correction, il en trouvait 3 ; il en faut 1. Il vérifie aussi que « 2 mains » est entièrement visible.

## QA-16 · Le tour en retard

- **`groups/show.blade.php`** : si la date du tour est passée et que la cagnotte n'est pas versée, un badge rouge s'affiche, par exemple « Versement prévu le 5 janvier, en retard de 64 jours ».
- **Test** : il crée les tours, puis se place le 10 mars : le badge doit afficher « en retard de 64 jours ». Le jour même du tour, aucun badge.

## QA-17 · La session expirée pendant une saisie

- **`bootstrap/app.php`** : Laravel lève une `AuthenticationException` quand une page demande une connexion. On intercepte seulement le cas d'un **formulaire envoyé** (POST) alors que la session a expiré :
  1. on retient la page d'avant, le formulaire, pour y revenir après la connexion ;
  2. on redirige vers la connexion avec un message.
- **`auth/login.blade.php`** : on affiche « Votre session a expiré : votre saisie n'a pas été enregistrée. Reconnectez-vous, puis enregistrez-la à nouveau. »
- **Pourquoi pas pour une simple page ?** Quelqu'un qui ouvre un lien privé sans être connecté n'a rien perdu. Le message l'inquiéterait pour rien. Un test le vérifie aussi.

## QA-18 · La connexion ne révèle plus qu'un numéro est inscrit

- **`LoginController.php`** : un compte sans code PIN reçoit maintenant le même message qu'un numéro inconnu, « Numéro ou code PIN incorrect. ».
- La page propose toujours, juste en dessous : « Première connexion, ou pas encore de code PIN ? Recevoir un code ». La personne n'est donc pas bloquée.
- **Le choix fait.** L'audit disait « à décider ensemble ». J'ai pris l'option qui protège les numéros, parce qu'elle ne coûte presque rien en facilité. Pour revenir en arrière, il suffit de remettre l'ancien message.
- **Tests** : `QaLot2Test` compare les deux messages, qui doivent être identiques. `PinTest` est mis à jour.

## QA-19 · WhatsApp sans destinataire

- **`app/Support/Site.php`** :
  - sans `SITE_WHATSAPP`, `Site::whatsapp()` renvoie vers la page Contact au lieu de `wa.me/?…`, qui demandait « à qui écrire ? » ;
  - nouvelle méthode `hasWhatsapp()`.
- **`site/contact.blade.php` et `components/site/layout.blade.php`** : le bouton « Écrire sur WhatsApp » de la page Contact et le bouton flottant sont masqués tant qu'il n'y a pas de numéro.
- **Dès que tu as le numéro**, écris `SITE_WHATSAPP=229XXXXXXXX` dans le `.env` du serveur : tout se réactive tout seul.

## QA-20 · Le plan du site

- **`SiteController@sitemap`** : chaque page y figure en français **et** en fon.
- **`SiteController@robots`** (nouveau) et une route `/robots.txt`. L'ancien fichier `public/robots.txt` est supprimé.
  - Le fichier doit donner l'**adresse complète** du sitemap, qui n'est pas la même sur ton ordinateur et sur le serveur. C'est pour ça que Laravel le génère.
  - Il interdit aussi aux moteurs de recherche l'espace connecté : `/groupes`, `/tableau-de-bord`, `/a/` et `/admin`.
- **`deploy/nginx-alodo.conf`** : Nginx envoie maintenant `/robots.txt` à Laravel. Avant, il cherchait seulement un fichier, qui n'existe plus.
- Les balises `hreflang` existaient déjà dans le layout du site.

## QA-21 · L'échéance du jour n'est pas un retard

**Le problème.** Le jour même de l'échéance, le membre était compté « en retard » et le rappel WhatsApp disait « Cotisations en retard ». C'est vexant pour quelqu'un qui n'a encore rien manqué.

- **`app/Services/Ledger/Balance.php`** :
  - nouveau champ `dueOnToday`, le montant de l'échéance qui tombe aujourd'hui ;
  - `dueToday()` : ce qui reste à payer sur cette échéance du jour. Les paiements servent les échéances dans l'ordre, donc celle du jour passe en dernier ;
  - `overdue()` : le **vrai** retard, sur des échéances passées ;
  - `isLate()` utilise maintenant `overdue()` ;
  - `summary()` peut afficher « À payer aujourd'hui : 5 000 FCFA ».
- **`MemberLedger.php`** : il calcule `dueOnToday`.
- **`ReminderController.php`** :
  - le message distingue « Cotisations en retard » et « À payer aujourd'hui » ;
  - le message au groupe ne compte que les vrais retards ;
  - la page dit « membres à relancer ».
- **Les pénalités ne changent pas** : elles attendaient déjà la fin du délai de grâce.
- **Test** : le 5 mars, le membre n'est pas en retard et le rappel ne parle pas de retard. Le 6 mars, il l'est.

---

## Vérifications finales

- `php artisan test` : 307 réussis.
- `./vendor/bin/pint --test` : OK.
- `npm run build` : OK.
- `npm run test:e2e` : 12 réussis. Ce sont ceux du lot 1, avec axe, plus les 3 nouveaux.

## Ce que tu dois faire

- Relire Figma : les couleurs sont faites, mais il reste les crochets de rédaction dans les maquettes du site.
- Pour la version publique : remplacer les « En cours » par les vraies informations, et renseigner `SITE_WHATSAPP` sur le serveur.
- Après la fusion et le déploiement : vérifier `https://ton-domaine/robots.txt`. La conf Nginx du serveur doit être recopiée depuis `deploy/nginx-alodo.conf`.
