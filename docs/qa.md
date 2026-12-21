# Audit QA d'Alodo (21 décembre 2026)

Audit fait sur `main` (commit 07264de), **sans corriger le code**. Chaque problème explique brièvement **pourquoi** c'en est un et **comment** le corriger.

## Conditions de l'audit

- **Base séparée :** une base SQLite à part dans le dossier temporaire, remplie avec `php artisan migrate --seed`. Ta base PostgreSQL n'a pas été touchée.
  - J'ai lancé l'app avec `php -S` et non `php artisan serve`. Cette commande relit le `.env` et aurait pu se brancher sur PostgreSQL.
  - J'ai forcé `MAIL_MAILER=log` et `WHATSAPP_DRIVER=log` : aucun vrai e-mail ni message WhatsApp n'est parti. Ton `.env` contient `MAIL_MAILER=smtp`, je l'ai donc remplacé pour l'audit seulement.
- **Navigateur :** Chrome piloté par Playwright, avec @axe-core/playwright pour l'accessibilité et Lighthouse 13 en mode mobile 3G (300 ms de latence, 700 kbit/s, processeur ralenti 4 fois) et en mode ordinateur.
- **Volume :** 239 pages parcourues avec 6 comptes, 208 captures en 360, 768, 1024 et 1440 px, plus de 60 envois de formulaires et 29 adresses testées par rôle.

### Comptes de test

Tous ont le PIN **135790**.

| Compte | Numéro | Rôle |
| :-- | :-- | :-- |
| Afi Démo (seeder) | 01 97 00 00 01 | Présidente de « Tontine du lundi » (avec Mutuelle) et de « Association des parents » (sans Mutuelle), administratrice de la plateforme |
| Kossi Démo (seeder, PIN ajouté) | 01 97 00 00 02 | Trésorier de « Tontine du lundi » |
| Ama Houngbo (seeder, PIN ajouté) | 01 97 00 00 03 | Membre simple |
| Nouveau Compte (créé) | 01 97 00 00 10 | Aucun groupe, aucune Mutuelle |
| Étranger Autre (créé) | 01 97 00 00 11 | Président d'un autre groupe, « Groupe privé d'un autre », pour tester le cloisonnement |

Yao (01 97 00 00 04) et Rachida (01 97 00 00 05) n'ont pas de PIN. Ils servent à tester le cas « compte sans PIN ».

---

## Résumé trié par gravité

| Id | Gravité | Catégorie | Problème | Statut |
| :-- | :-- | :-- | :-- | :-- |
| QA-01 | **Bloquant** | Contenu | 17 textes provisoires « [à remplir] » visibles sur le site public, dont les mentions légales | ✅ Pilote : « En cours » à la place des crochets (lot 2) |
| QA-02 | Majeur | Accessibilité | Texte blanc sur le rouge Alodo : contraste 4,33 pour un minimum de 4,5, sur tous les boutons principaux | ✅ Corrigé (lot 1) |
| QA-03 | Majeur | Affichage | Espace admin : la barre d'onglets déborde de 148 px à 360 px | ✅ Corrigé (lot 1) |
| QA-04 | Majeur | Affichage | Pages d'erreur 403, 404, 419, 429 et 500 en anglais, sans logo ni lien de retour | ✅ Corrigé (lot 1) |
| QA-05 | Majeur | Formulaires | Messages d'erreur en partie en anglais ou avec des noms techniques (« today », « paid on ») | ✅ Corrigé (lot 1) |
| QA-06 | Majeur | Fonctionnel | Une cotisation datée de 1900 est acceptée | ✅ Corrigé (lot 1) |
| QA-07 | Majeur | Fonctionnel | Un membre ajouté en cours de cycle est « en retard » tout de suite, puis pénalisé la nuit même | ✅ Corrigé (lot 1) |
| QA-08 | Majeur | Sécurité | Après la déconnexion, le bouton retour réaffiche les données privées | ✅ Corrigé (lot 1) |
| QA-09 | Majeur | Performance | Requêtes N+1 : 126 requêtes SQL pour le tableau de bord avec 7 membres | ✅ Corrigé (lot 1) |
| QA-10 | Mineur | Accessibilité | La barre de progression des paiements n'a pas de nom accessible | ✅ Corrigé (lot 1, pour la CI axe) |
| QA-11 | Mineur | Accessibilité | Le tableau du bilan défile mais n'est pas atteignable au clavier | ✅ Corrigé (lot 2) |
| QA-12 | Mineur | Accessibilité | Après une erreur, le curseur ne va pas sur le premier champ en erreur | ✅ Corrigé (lot 2) |
| QA-13 | Mineur | Accessibilité | L'espace connecté n'a pas de lien « Aller au contenu » | ✅ Corrigé (lot 2) |
| QA-14 | Mineur | Affichage | Le bouton « Annuler » de l'historique sort de la carte en 360 et 768 px | ✅ Corrigé (lot 2) |
| QA-15 | Mineur | Affichage | Page du groupe en 360 px : titre « Règles du groupe » écrasé, nom de membre coupé | ✅ Corrigé (lot 2) |
| QA-16 | Mineur | Fonctionnel | Un tour dont la date est passée depuis 46 jours n'est pas signalé | ✅ Corrigé (lot 2) |
| QA-17 | Mineur | Fonctionnel | Session expirée pendant une saisie : retour à la connexion sans explication, saisie perdue | ✅ Corrigé (lot 2) |
| QA-18 | Mineur | Sécurité | Le message de connexion révèle qu'un numéro a un compte sans PIN | ✅ Corrigé (lot 2) |
| QA-19 | Mineur | Liens | Le bouton WhatsApp du site s'ouvre sans destinataire (`SITE_WHATSAPP` vide) | ✅ Corrigé (lot 2) |
| QA-20 | Mineur | Liens et SEO | `sitemap.xml` sans les pages en fon, `robots.txt` sans ligne `Sitemap:` | ✅ Corrigé (lot 2) |
| QA-21 | Mineur | Fonctionnel | Le jour de la première échéance, le membre est déjà compté « en retard » dans les rappels | ✅ Corrigé (lot 2) |

En résumé : **1 bloquant, 8 majeurs, 12 mineurs**.

**Lot 1 (branche `fix/qa-lot-1`) :** les 8 majeurs et QA-10 sont corrigés, chacun avec un test qui aurait détecté le problème (détail dans `docs/qa-lot-1-explications.md`). QA-01 attend les vraies informations légales : le test `PlaceholderTextTest` est prêt et le rendra bloquant à la mise en ligne. Les mineurs QA-11 à QA-21 ont été corrigés au lot 2 (branche `fix/qa-lot-2`, voir `docs/qa-lot-2-explications.md`). Les droits entre rôles, la protection XSS et CSRF, le blocage du PIN et le double envoi ont résisté à tous les tests (voir « Ce qui fonctionne bien » à la fin).

---

## Détail des problèmes

### QA-01 · Textes provisoires visibles sur le site public
> **Lot 2 (décision d'Horacio, 21/12/2026) :** on ouvre un pilote sans attendre toutes les infos légales. Les informations manquantes s'affichent « En cours » (`x-site.en-cours`), les notes de rédaction sont retirées. `PlaceholderTextTest` interdit désormais tout `a-remplir` et tout texte entre crochets sur les pages publiques (fr et fon).
> **Lot 1 :** test `tests/Feature/PlaceholderTextTest.php` ajouté. Il est « incomplet » tant que les textes existent, et bloquant avec `ALODO_LAUNCH_CHECK=1` (étape ajoutée dans `docs/deploiement-vps.md`).
- **Pages :** `/contact`, `/mentions-legales`, `/cgu`, `/confidentialite`, `/faq`, `/tarifs`, `/securite`, `/rejoindre`, `/` (accueil), en visiteur.
- **Gravité :** bloquant pour la mise en ligne.
- **Reproduction :** ouvrir `/contact`. Sous le titre, on lit « [Ajouter « en français ou en fon » seulement si quelqu'un peut répondre en fon.] ». Sur `/mentions-legales`, on lit « [forme juridique, capital] », « [adresse à Cotonou] », « [numéro RCCM et IFU] », « [nom et prénom] » et « [nom de l'hébergeur, adresse] ».
- **Pourquoi c'est un problème :** un visiteur voit un site inachevé. Surtout, les mentions légales (éditeur, directeur de la publication, hébergeur) sont **obligatoires** pour un site commercial.
- **Cause :** des `<span class="a-remplir">` laissés volontairement pendant la rédaction (style dans `resources/css/app.css:166`). On en trouve 17 dans `resources/views/site/` : `contact.blade.php:13` et `:32`, `mentions-legales.blade.php:5-7`, `cgu`, `confidentialite`, `faq.blade.php:21`, `tarifs.blade.php:106` et `:108`, `securite`, `rejoindre.blade.php:16-17`, `accueil.blade.php:223`.
- **Correctif proposé :**
  - Tu me donnes les vraies informations (forme juridique, RCCM, IFU, hébergeur, numéro…), ou on retire la phrase.
  - J'ajoute ensuite un test qui échoue si `a-remplir` apparaît encore dans une page publique, comme celui fait pour « [nom de la startup] ».

### QA-02 · Contraste insuffisant du rouge Alodo
> **Corrigé (lot 1) :** `--color-rouge` passe à `#CC3D2E` (4,91) ; le point du logo garde `#D94535` (`--color-rouge-logo`). Textes blancs pleins sur le rouge, `text-white/60` minimum sur le pied de page sombre. Test : `ColorContrastTest`.
- **Pages :** toutes. Axe le signale 74 fois, de 6 à 13 éléments par page sur le site vitrine.
- **Gravité :** majeur.
- **Reproduction :** lancer axe sur `/` ou `/connexion`. Il signale « contraste 4,33 (blanc sur #D94535) » sur les boutons « Créer mon groupe », « Se connecter », sur les étiquettes et sur les cartes rouges.
- **Pourquoi c'est un problème :** la règle WCAG AA demande un contraste d'au moins 4,5:1 pour un texte normal. Au soleil, sur un écran bon marché, un texte peu contrasté devient difficile à lire.
  - Autres cas relevés : `text-white/90` sur le rouge (3,77), `text-white/80` sur le rouge (3,28), et `text-white/45` sur l'encre dans le pied de page sombre (4,27, sur `/faq` et `/contact`).
- **Cause :** `resources/css/app.css:39` (`--color-rouge: #D94535`) avec `.btn-primaire` en `text-white` (`app.css:71`), plus les classes d'opacité dans les vues du site.
- **Correctif proposé :**
  - Pour le fond des boutons, assombrir très légèrement le rouge : `#CC3D2E` donne 4,91:1, une différence presque invisible à l'œil. Le point rouge du logo peut garder `#D94535`, car un logo n'est pas soumis à cette règle.
  - Pour le texte blanc transparent sur rouge, utiliser du blanc plein.
  - Pour le pied de page sombre, passer de `text-white/45` à `text-white/60` ou plus.
  - Il faudra mettre à jour la charte Figma « Fondations » pour que le design et le code restent alignés.

### QA-03 · L'espace admin déborde sur téléphone
> **Corrigé (lot 1) :** `flex-wrap` sur `admin/_nav.blade.php`. Test navigateur : `tests/e2e/admin-mobile.spec.js` (360 px).
- **Pages :** `/admin`, `/admin/comptes`, `/admin/groupes`, `/admin/groupes/{id}` et `/admin/messages`, en administratrice, à 360 px.
- **Gravité :** majeur.
- **Reproduction :** ouvrir `/admin` sur un téléphone. Les 4 onglets (« Indicateurs », « Groupes », « Comptes », « Messages ») font 508 px de large : la page défile de côté et l'onglet « Messages » est à moitié caché.
- **Pourquoi c'est un problème :** une page qui défile horizontalement donne une impression de site cassé, et on rate des onglets.
- **Cause :** `resources/views/admin/_nav.blade.php:2`, avec `class="mb-5 flex gap-2"` sans retour à la ligne.
- **Correctif proposé :** ajouter `flex-wrap`, ou `overflow-x-auto` pour un défilement voulu de la barre seule. On ajoutera un test Playwright de débordement à 360 px.

### QA-04 · Pages d'erreur en anglais
> **Corrigé (lot 1) :** `resources/views/errors/` (403, 404, 419, 429, 500, 503) en français avec logo et lien de retour. Test : `FrenchMessagesTest`.
- **Pages :** toute adresse inconnue (404), une page interdite (403, par exemple `/groupes/1` pour le nouveau compte), un formulaire envoyé avec un jeton expiré (419), trop de requêtes (429), et une erreur serveur (500). Tous les rôles sont concernés.
- **Gravité :** majeur.
- **Reproduction :** ouvrir `/page-qui-nexiste-pas`. La page affiche « 404 Not Found » en anglais, avec `lang="en"`, sans logo ni lien vers l'accueil.
- **Pourquoi c'est un problème :** les utilisateurs d'Alodo ne parlent pas tous anglais et se retrouvent bloqués sans bouton pour repartir. La page 403 est fréquente, par exemple pour un lien de groupe transféré à une mauvaise personne.
- **Cause :** il n'y a pas de dossier `resources/views/errors/`, donc Laravel affiche ses pages par défaut.
- **Correctif proposé :** créer `errors/403`, `404`, `419`, `429` et `500.blade.php` en français, aux couleurs d'Alodo, avec un bouton « Retour à l'accueil » ou « Se reconnecter ». Ajouter un test qui vérifie que la page 404 est en français.

### QA-05 · Messages de validation en anglais ou techniques
> **Corrigé (lot 1) :** `lang/fr/validation.php` complété (toutes les règles, « aujourd'hui », noms de champs). Test : `FrenchMessagesTest` (règles et 17 formulaires).
- **Pages :** `/profil`, `/groupes/{id}/cotisations/nouvelle`, `/groupes/{id}/versement`, `/groupes/nouveau` et `/groupes/{id}/regles`, en présidente.
- **Gravité :** majeur.
- **Reproduction et messages obtenus :**
  - profil avec l'e-mail `pas-un-email` : « The email field must be a valid email address. » ;
  - cotisation datée de 2030 : « … antérieure ou égale à **today**. » ;
  - groupe commençant en 2000 : « … postérieure ou égale au **today**. » ;
  - versement daté de 2030 : « Le champ **paid on** … » ;
  - formulaire de cotisation vide : « Le champ **client uuid** est obligatoire. » ;
  - règles : « Le champ **penalty kind** est obligatoire. ».
- **Pourquoi c'est un problème :** l'utilisateur ne comprend pas ce qu'il doit corriger.
- **Cause :** `lang/fr/validation.php` ne traduit que certaines règles (il manque `email`, `unique`, `numeric`, `min.array`…). Le mot `today` n'est jamais traduit. Le tableau `attributes` ne contient pas `paid_on`, `client_uuid`, `penalty_kind`, `amount_fcfa`… Les contrôleurs `PayoutController.php:44` et `GroupRulesController` ne donnent pas de nom lisible à leurs champs.
- **Correctif proposé :**
  - Compléter `lang/fr/validation.php`. Le plus simple est de partir des traductions françaises officielles du paquet `laravel-lang/lang`.
  - Ajouter les noms de champs dans `attributes` (`paid_on` donne « date », etc.) et des messages propres pour les dates, par exemple « La date ne peut pas être dans le futur. ».
  - Ajouter un test qui envoie des formulaires invalides et vérifie l'absence de mots anglais.

### QA-06 · Une cotisation datée de 1900 est acceptée
> **Corrigé (lot 1) :** `App\Support\PaymentDate` : date entre le début du groupe et aujourd'hui, pour cotisation, versement, caisse sociale et saisie hors ligne ; `min` ajouté aux champs date. Test : `PaymentDateTest`.
- **Page :** `POST /groupes/1/cotisations`, en présidente (même chose pour le trésorier).
- **Gravité :** majeur.
- **Reproduction :** enregistrer une cotisation de 5 000 FCFA datée du 01/01/1900. Elle est enregistrée (opération n° 23 dans la base d'audit), et le reçu est créé.
- **Pourquoi c'est un problème :**
  - une faute de frappe sur l'année (2062 au lieu de 2026 est refusée, mais 1926 passe) crée un paiement avant même le début du groupe ;
  - le bilan d'une période, les pénalités et la caisse sociale reposent sur ces dates.
- **Cause :** les règles n'ont qu'une borne haute (`before_or_equal:today`), pas de borne basse :
  - `app/Http/Requests/StoreContributionRequest.php:20` ;
  - `PayoutController.php:47` ;
  - `SocialFundController.php:50`, `:74` et `:102`.
- **Correctif proposé :** ajouter `after_or_equal:` la date de début du groupe, ou au moins un an en arrière. Ajouter un test pour 1900 et pour la veille du début du groupe.

### QA-07 · Un membre ajouté en cours de cycle est pénalisé tout de suite
> **Corrigé (lot 1, option B) :** colonne `memberships.joined_on`. Les échéances d'avant l'arrivée sont « À rattraper : X FCFA », jamais pénalisées ; celles d'après suivent la règle normale. Test : `LateJoinerTest`.
- **Page :** `/groupes/1/membres/nouveau`, puis la fiche du membre, en présidente.
- **Gravité :** majeur. C'est une erreur de calcul d'argent.
- **Reproduction :**
  1. Le 21/12, ajouter un membre à « Tontine du lundi », qui a commencé le 05/10.
  2. Sa fiche affiche aussitôt « En retard de 15 000 FCFA », avec trois échéances passées.
  3. Lancer `php artisan alodo:penalites` (la tâche de nuit) : il reçoit 3 pénalités de 500 FCFA pour le 05/10, le 05/11 et le 05/12, des dates où il n'était pas encore membre.
  4. De plus, les tours sont déjà tirés, donc il n'a pas de tour dans ce cycle mais doit payer tout le cycle.
- **Pourquoi c'est un problème :** une personne de bonne foi se retrouve « en retard » et pénalisée le jour de son arrivée. Cela crée des disputes, alors qu'Alodo promet des comptes justes.
- **Cause :** `app/Services/Ledger/MemberLedger.php:99` et `PeriodSchedule::dueCountAt()` comptent les échéances depuis `group->starts_on`, sans tenir compte de la date d'arrivée du membre. `PenaltyService::applyAutomatic()` (`PenaltyService.php:59`) suit le même calcul.
- **Correctif proposé (décision métier à prendre ensemble) :**
  - **Option A :** les échéances d'un membre commencent à sa date d'arrivée.
  - **Option B :** il doit rattraper les échéances passées (cas d'une tontine rotative), mais sans pénalité avant son arrivée. Le président voit alors un message clair : « Ce membre doit rattraper 15 000 FCFA ».
  - Dans les deux cas, ajouter un test « membre arrivé en cours de cycle ».

### QA-08 · Le bouton retour réaffiche des données privées après la déconnexion
> **Corrigé (lot 1) :** `Cache-Control: no-store, private` pour tout utilisateur connecté et les liens personnels `/a/{jeton}` (`SecurityHeaders`). Test : `PrivatePagesCacheTest`.
- **Page :** toutes les pages connectées, par exemple `/groupes/1/membres/5`. Testé avec le trésorier.
- **Gravité :** majeur. Au Bénin, un téléphone est souvent partagé.
- **Reproduction :** ouvrir la fiche de Rachida, cliquer sur « Déconnexion », puis sur le bouton retour du navigateur. La fiche réapparaît, avec son retard et son numéro.
- **Pourquoi c'est un problème :** la personne suivante qui prend le téléphone voit les dettes et les numéros des membres sans se connecter.
- **Cause :** les pages privées sont envoyées avec `Cache-Control: no-cache, private`, sans `no-store`. Le navigateur garde donc la page en mémoire. Les en-têtes de sécurité sont posés dans `app/Http/Middleware/SecurityHeaders.php:24`.
- **Correctif proposé :** pour les pages d'un utilisateur connecté, envoyer `Cache-Control: no-store, private`. Laravel a pour cela le middleware `cache.headers`. Ajouter un test qui vérifie l'en-tête sur `/tableau-de-bord`.

### QA-09 · Requêtes N+1 sur les pages de groupe
> **Corrigé (lot 1) :** `MemberLedger::balances()` calcule tous les soldes en 3 requêtes, `User::roleIn()` est gardé le temps d'une requête. Page groupe : 100 → 30 requêtes, et ce nombre ne grandit plus avec les membres. Test : `QueryCountTest` (5 puis 15 membres, et mode strict sans chargement paresseux).
- **Pages :** comptages faits avec 7 membres.
  - `/tableau-de-bord` : **126 requêtes SQL** ;
  - `/groupes/1` : 100 ;
  - `/groupes/1/cotisations/nouvelle` : 73 ;
  - `/groupes/1/rappels` : 67 ;
  - `/groupes/1/bilan` et `bilan.pdf` : 64 et 68.
- **Gravité :** majeur pour la suite. Aujourd'hui les pages restent rapides (moins de 170 ms), mais le nombre de requêtes grandit avec chaque membre.
- **Reproduction :** compter les requêtes par page, ou activer `Model::preventLazyLoading()`. Les pages `/groupes/1`, `/rappels` et `/cotisations/nouvelle` lèvent alors « lazy load [group] on model [Membership] ».
- **Pourquoi c'est un problème :** « N+1 », c'est une requête par membre au lieu d'une seule pour tous. Ici, chaque membre déclenche environ 8 requêtes :
  - la même requête « cycle en cours » est relancée jusqu'à 44 fois ;
  - le « nombre de tours » est recompté 30 fois.
  Avec une Mutuelle de 3 groupes de 30 membres, le tableau de bord dépasserait 700 requêtes.
- **Cause :**
  - `app/Models/Group.php:60` : `currentCycle()` refait la requête à chaque appel ;
  - `app/Services/Ledger/MemberLedger.php:130` et `:159` : `$cycle->turns()->count()` est recompté pour chaque membre ;
  - le `group` de chaque `Membership` n'est pas chargé à l'avance ;
  - `app/Models/User.php:72` : `roleIn()` relance une requête à chaque vérification de droit (14 fois sur `/groupes/1`).
- **Correctif proposé :**
  - mémoriser le cycle en cours et son nombre de tours une fois par requête, par exemple avec `once()` de Laravel ou une propriété du groupe ;
  - charger `memberships.group` avec `with()` ;
  - faire de même pour le rôle ;
  - ajouter un test qui vérifie qu'une page de groupe reste sous un nombre fixe de requêtes, quel que soit le nombre de membres.

### QA-10 · Barre de progression sans nom
> **Corrigé (lot 1) :** `aria-label` et `aria-valuetext` sur la barre (axe la signalait « serious », ce qui aurait fait échouer la nouvelle CI). Test : `tests/e2e/accessibilite.spec.js`.
- **Page :** `/groupes/1` (carte « Tour 2 sur 6 »), pour tous les rôles qui voient les membres.
- **Gravité :** mineur.
- **Pourquoi :** un lecteur d'écran annonce « barre de progression » sans dire de quoi il s'agit.
- **Cause :** `resources/views/groups/show.blade.php:56`, `role="progressbar"` sans `aria-label`.
- **Correctif :** ajouter `aria-label="Membres à jour"`.

### QA-11 · Tableau du bilan inaccessible au clavier sur téléphone
> **Corrigé (lot 2) :** `role="region"`, `aria-label` et `tabindex="0"` sur le tableau. Test : `QaLot2Test`.
- **Page :** `/groupes/1/bilan` à 360 px, en présidente ou trésorier.
- **Gravité :** mineur.
- **Pourquoi :** le tableau défile de côté, mais une personne au clavier ne peut pas le faire défiler.
- **Cause :** `resources/views/reports/show.blade.php:32`, un `overflow-x-auto` sans `tabindex`.
- **Correctif :** ajouter `tabindex="0"`, `role="region"` et `aria-label="Tableau du bilan"`.

### QA-12 · Le curseur ne va pas au champ en erreur
> **Corrigé (lot 2) :** `resources/js/focus-error.js` place le curseur sur le premier `[aria-invalid=true]` ; le formulaire de contact marque ses champs en erreur. Test navigateur : `tests/e2e/qa-lot-2.spec.js`.
- **Pages :** `/contact` et les formulaires de l'app.
- **Gravité :** mineur.
- **Reproduction :** envoyer le formulaire de contact vide. Les erreurs s'affichent, mais le curseur reste en haut de la page (`document.activeElement` = `body`).
- **Pourquoi :** sur un petit écran, l'utilisateur ne voit pas l'erreur. Avec un lecteur d'écran, il ne l'entend pas.
- **Correctif :** au chargement, placer le curseur sur le premier champ en erreur (`[aria-invalid=true]`) avec quelques lignes dans `resources/js/app.js`. Le composant `x-field` pose déjà `aria-invalid` et `aria-describedby`, ce qui est bien.

### QA-13 · Pas de lien « Aller au contenu » dans l'espace connecté
> **Corrigé (lot 2) :** lien « Aller au contenu » et `<main id="contenu">` dans `components/layout.blade.php`. Test : `QaLot2Test`.
- **Pages :** toutes les pages après connexion.
- **Gravité :** mineur.
- **Cause :** le site vitrine en a un (`components/site/layout.blade.php:47`), mais pas `components/layout.blade.php`.
- **Correctif :** ajouter le même lien et un `id="contenu"` sur le `<main>`.

### QA-14 · Le bouton « Annuler » de l'historique sort de la carte
> **Corrigé (lot 2) :** la ligne passe à la ligne et le formulaire ouvert prend toute la largeur (fiche membre et caisse sociale). Test navigateur.
- **Pages :** `/groupes/1/membres/{id}` et `/groupes/1/caisse-sociale` à 360 et 768 px, en présidente ou trésorier.
- **Gravité :** mineur.
- **Reproduction :** ouvrir la fiche de Rachida sur téléphone et dérouler « Annuler » sur une pénalité. Le bouton rouge « Annuler » dépasse de 13 à 21 px à droite, coupé par la carte.
- **Cause :** `resources/views/members/_history.blade.php:53`. Le contenu du `<details>` est placé à droite sans largeur maximale. Même chose dans `social-fund/show.blade.php`.
- **Correctif :** sur petit écran, mettre le formulaire d'annulation sous la ligne et non à côté.

### QA-15 · Page du groupe serrée sur téléphone
> **Corrigé (lot 2) :** liens sous le titre en petit écran, « 2 mains » jamais coupé. Test navigateur.
- **Page :** `/groupes/1` à 360 px, en présidente.
- **Gravité :** mineur.
- **Reproduction et constats :**
  - « Règles du groupe » est coupé sur 3 lignes, à côté de 3 liens (« Journal », « Abonnement », « Modifier ») ;
  - le nom « Ama Houngbo · 2 ma… » est tronqué, alors que c'est le nombre de mains qui compte.
- **Cause :** `resources/views/groups/show.blade.php:138`, avec le titre et les liens sur la même ligne, et `:98`, avec `truncate`.
- **Correctif :** passer les liens sous le titre en petit écran, et afficher « 2 mains » sur sa propre ligne.

### QA-16 · Un tour en retard n'est pas signalé
> **Corrigé (lot 2) :** badge « Versement prévu le …, en retard de N jours ». Test : `QaLot2Test`.
- **Page :** `/groupes/1`, en présidente ou trésorier.
- **Gravité :** mineur.
- **Reproduction :** au 21/12, la carte indique « C'est le tour de Rachida Bello · jeudi 5 novembre », sans aucune mention de retard.
- **Pourquoi :** le président ne voit pas que la cagnotte aurait dû être versée il y a 46 jours.
- **Cause :** `resources/views/groups/show.blade.php:45` affiche la date sans la comparer à aujourd'hui.
- **Correctif :** si `due_on` est passée, afficher « Prévu le 5 novembre, en retard de 46 jours » en rouge. On peut aussi l'ajouter aux notifications du jour.

### QA-17 · Session expirée pendant une saisie
> **Corrigé (lot 2) :** message « Votre session a expiré… » sur la connexion, retour au formulaire ensuite (`bootstrap/app.php`). Test : `QaLot2Test`.
- **Page :** `/groupes/1/cotisations/nouvelle`, en trésorier.
- **Gravité :** mineur.
- **Reproduction :** remplir une cotisation de 7 777 FCFA, laisser expirer la session (120 minutes, simulée en effaçant les cookies), puis enregistrer. On revient à `/connexion` sans aucun message, et le montant saisi est perdu.
- **Pourquoi :** le trésorier ne sait pas si la cotisation a été enregistrée. Il risque de la ressaisir deux fois, ou de l'oublier.
- **Correctif :** afficher « Votre session a expiré, reconnectez-vous puis enregistrez à nouveau » sur la page de connexion. On peut aussi allonger `SESSION_LIFETIME` pour l'espace connecté, puisque le PIN protège déjà l'entrée.

### QA-18 · La connexion révèle qu'un compte existe sans PIN
> **Corrigé (lot 2) :** même message « Numéro ou code PIN incorrect. » que pour un numéro inconnu ; le lien « Recevoir un code » reste sur la page. Test : `QaLot2Test`, `PinTest`.
- **Page :** `/connexion`, en visiteur.
- **Gravité :** mineur.
- **Reproduction :**
  - un numéro inconnu affiche « Numéro ou code PIN incorrect. », ce qui est correct ;
  - le numéro de Yao (compte sans PIN) affiche « Vous n'avez pas encore de code PIN… ».
- **Pourquoi :** n'importe qui peut savoir qu'un numéro est inscrit sur Alodo. Le risque est faible, mais c'est une information personnelle.
- **Correctif :** c'est un compromis entre facilité et confidentialité. On pourrait afficher le même message dans les deux cas, en ajoutant « Première connexion ? Recevez un code. ». À décider ensemble.

### QA-19 · Bouton WhatsApp du site sans destinataire
> **Corrigé (lot 2) :** sans `SITE_WHATSAPP`, les liens mènent à la page Contact et le bouton flottant est masqué. Test : `QaLot2Test`.
- **Pages :** `/contact`, `/` et les autres pages avec « Écrire sur WhatsApp », en visiteur.
- **Gravité :** mineur. C'est un réglage à faire avant le lancement.
- **Constat :** le lien est `https://wa.me/?text=…`, sans numéro, donc WhatsApp demande à qui écrire.
- **Cause :** `SITE_WHATSAPP` est vide dans `.env` et dans `.env.production.example:82`. C'est le comportement prévu par `app/Support/Site.php:53`.
- **Correctif :** renseigner le numéro WhatsApp d'Alodo dès que tu l'as. On peut aussi masquer le bouton tant que le numéro est vide.

### QA-20 · Plan du site incomplet
> **Corrigé (lot 2) :** sitemap fr + fon, `robots.txt` généré par Laravel avec la ligne `Sitemap:` (et la conf Nginx adaptée). Les `hreflang` existaient déjà. Test : `QaLot2Test`.
- **Pages :** `/sitemap.xml` et `/robots.txt`.
- **Gravité :** mineur.
- **Constat :**
  - le sitemap liste les 9 pages en français, mais pas les 9 pages en fon (`/fon/...`) ;
  - `robots.txt` ne contient pas la ligne `Sitemap: https://…/sitemap.xml` ;
  - les pages n'ont pas de balises `hreflang` qui relient chaque version française à sa version en fon.
- **Correctif :** ajouter les pages en fon au sitemap (`SiteController@sitemap`), la ligne `Sitemap:` à `public/robots.txt`, et des `<link rel="alternate" hreflang>` dans le layout du site.

### QA-21 · « En retard » le jour même de l'échéance
> **Corrigé (lot 2) :** `Balance::dueToday()` et `overdue()` : l'échéance du jour est « À payer aujourd'hui », pas un retard. Test : `QaLot2Test`.
- **Page :** `/groupes/3/rappels`, en président du groupe créé le jour de l'audit.
- **Gravité :** mineur.
- **Reproduction :** créer un groupe qui commence aujourd'hui. Les rappels affichent tout de suite « Un membre a un retard » et « Cotisations en retard : 2 000 FCFA ».
- **Pourquoi :** une échéance qui tombe aujourd'hui n'est pas encore en retard, surtout avec 3 jours de grâce. Le message de rappel envoyé sur WhatsApp serait vexant.
- **Correctif :** distinguer « à payer aujourd'hui » et « en retard » (après l'échéance, ou après le délai de grâce) dans le calcul utilisé par les rappels.

---

## Ce qui fonctionne bien

- **Droits entre rôles (29 adresses × 6 comptes) :**
  - un membre ne voit que sa propre fiche, et pas les pages de saisie, le bilan, les tours ou les règles (réponse 403) ;
  - le trésorier saisit, mais ne peut pas modifier les règles, la commission ou les tours, ni nommer un président ;
  - le président d'un autre groupe ne peut ni lire ni écrire dans « Tontine du lundi » ;
  - une opération d'un autre groupe appelée via son propre groupe donne 404, grâce à `scopeBindings()`.
- **Failles XSS :** des noms de membre et de groupe contenant `<script>` ou `<svg onload>`, et un message de contact piégé, sont bien neutralisés partout : fiche, tableau de bord et administration.
- **CSRF :** un envoi sans jeton est refusé (419).
- **Code PIN :** le compteur d'essais restants est juste. Après 5 erreurs, le blocage dure 15 minutes et refuse même le bon PIN. Les limites de fréquence répondent bien 429 (contact à 5 par minute, connexion à 10 par minute).
- **Double envoi :**
  - un double-clic réel n'enregistre qu'une seule cotisation, grâce au bouton occupé et au `client_uuid` ;
  - un même `client_uuid` envoyé deux fois ne crée qu'une opération.
- **Validation :** montants négatifs, nuls, énormes, décimaux ou avec espaces, date future, membre d'un autre groupe et téléphone invalide sont bien refusés. Les messages sur le téléphone sont clairs et en français.
- **Pénalités :** relancer `alodo:penalites` deux fois le même jour n'ajoute rien la deuxième fois.
- **Hors ligne :** sans réseau, `/groupes/1` affiche la page « Hors ligne ».
- **Liens et pages :** aucune image cassée ni ancre morte. Un seul `<h1>` par page, `lang="fr"` ou `lang="fon"` partout, et aucune erreur JavaScript dans la console.
- **Performance (Lighthouse) :**

  | Page | Mobile 3G | Ordinateur |
  | :-- | :-- | :-- |
  | Accueil | 93 (LCP 2,5 s) | 99 |
  | Connexion | 100 | 100 |
  | Tableau de bord | 99 | 100 |
  | Groupe | 98 | 100 |
  | Fiche membre | 99 | 100 |

  Le CLS ne dépasse pas 0,065 et les pages pèsent entre 170 et 270 Ko.
  - L'avertissement « cache » de Lighthouse vient du serveur de test : `deploy/nginx-alodo.conf` met déjà `expires 1y` et gzip en production.
- **Charte :** polices Outfit et Inter bien chargées, montants en FCFA avec un espace pour les milliers, dates au format JJ/MM/AAAA.

## Limites de l'audit

- **INP :** il ne se mesure qu'avec de vrais utilisateurs. Lighthouse donne à la place le TBT (blocage du processeur), entre 0 et 110 ms.
- **Envois réels :** les envois WhatsApp, e-mail et notifications push n'ont pas été faits.
- **Contenu des PDF :** j'ai vérifié que `bilan.pdf` et `reglement.pdf` répondent 200, mais pas leur contenu.
- **Appareils :** pas de test sur un vrai téléphone, et pas d'essai du parcours de paiement d'abonnement réel (seulement la simulation).
- **Index de la base :** non vérifiés sur PostgreSQL, car l'audit tournait sur SQLite. Avec ce volume de données, aucune page lente n'est apparue.
