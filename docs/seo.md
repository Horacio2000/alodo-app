# SEO d'Alodo : audit et propositions

**Ce document ne change aucun code.** Il prépare l'étape 3, qui attend ton accord.

**Version 2 (23/12/2026)**, après tes réponses :
- les pages de Mutuelle ne vont sur Google que si leur créateur le choisit (§ 2.2, « Page de Mutuelle ») ;
- les promesses sont remplacées par des formulations factuelles (§ 2.5) ;
- la limite gratuite de 15 membres est réglée (§ 1.4, point 12).

**Comment l'audit a été fait :**
- le site a tourné en local, sur la branche `main` du 23/12/2026 ;
- un vrai navigateur a ouvert chaque page sur un écran de téléphone (390 px) ;
- un script a relevé les balises, les titres, les liens, les images et le poids de chaque page.

---

## Partie 1 · Audit

### 1.1 Les pages et leur exclusion de Google

Une page privée doit rester hors de Google. Il existe deux moyens de l'en écarter :
- **`robots.txt`** dit au robot « n'entre pas ». Mais si un lien externe pointe vers la page, Google peut quand même afficher son adresse, sans contenu ;
- **`noindex`**, une balise dans la page, dit « n'affiche jamais cette page ». Pour la lire, le robot doit pouvoir entrer.

Il faut donc choisir l'un **ou** l'autre pour chaque page, pas les deux. Une page bloquée par `robots.txt` ne laisse jamais lire son `noindex`.

| Page privée | Réponse à un visiteur | `robots.txt` | `noindex` | Verdict |
|---|---|---|---|---|
| `/tableau-de-bord` | redirection vers `/connexion` | ✅ Disallow | – | OK |
| `/groupes/…` | redirection vers `/connexion` | ✅ Disallow | – | OK |
| `/admin` | redirection vers `/connexion` | ✅ Disallow | – | OK |
| `/profil`, `/notifications` | redirection vers `/connexion` | ❌ | – | Sans risque : Google ne voit que la redirection. À ajouter pour la propreté |
| `/inscription` | **200, page visible** | ❌ | ❌ | ⚠️ Indexable |
| `/connexion`, `/connexion/code` | **200, page visible** | ❌ | ❌ | ⚠️ Indexable |
| `/verification` | redirection vers `/connexion` | ❌ | ❌ | Sans risque |
| `/a/{jeton}` (espace membre) | 200 avec un vrai lien, 404 sinon | ✅ Disallow `/a/` | ✅ | ⚠️ Les deux à la fois : on peut garder les deux, car le lien est secret et n'est jamais publié |
| `/hors-ligne` | **200** | ❌ | ❌ | ⚠️ Indexable : une page vide de sens pour Google |
| `/rejoindre` (site) | 200 | ❌ | ❌ | ⚠️ Page d'invitation : hors du sitemap, mais indexable |

**Pages publiques** :
- 10 pages du site, chacune en français et en fon, soit 20 adresses ;
- les pages de Mutuelle `/m/{slug}` ;
- le règlement PDF de chaque Mutuelle.

**Remarque.** Il n'y a pas de page « Fonctionnement ». C'est la section « Comment ça marche » de l'accueil (`/#fonctionnalites`) qui joue ce rôle.

### 1.2 Pages publiques, en français

Ces données sont relevées dans le navigateur. Les longueurs se comptent en caractères.

| Page | URL fr / fon | `title` (longueur) | Meta description (longueur) | H1 |
|---|---|---|---|---|
| Accueil | `/` · `/fon` | Alodo · Votre tontine, sans cahier ni calculs (45) | Alodo calcule les cotisations… Gratuit jusqu'à 15 membres. (**178, trop long**) | 1 |
| Tarifs | `/tarifs` · `/fon/tarifs` | Tarifs · Alodo (14) | Un prix pour tout le groupe… (118) | 1 |
| Sécurité | `/securite` · `/fon/securite` | Sécurité · Alodo (16) | Votre argent reste à votre groupe… (89) | 1 |
| FAQ | `/faq` · `/fon/faq` | Questions fréquentes · Alodo (28) | Toutes les réponses avant de créer… (93) | 1 |
| Contact | `/contact` · `/fon/contact` | Contact · Alodo (15) | Une question sur Alodo ?… (69) | 1 |
| Tontine rotative | `/tontine-rotative` · `/fon/tontine-rotative` | Tontine rotative · Alodo (24) | Gérez l'ordre des tours sans dispute… (85) | 1 |
| Rejoindre | `/rejoindre` · `/fon/rejoindre` | Rejoindre un groupe · Alodo (27) | Votre trésorier vous invite… (91) | 1, mais **coupé** : le H1 ne contient que « votre groupe sur Alodo. » |
| Mentions légales | `/mentions-legales` · `/fon/…` | Mentions légales · Alodo (24) | Mentions légales du site Alodo. (31) | 1 |
| Confidentialité | `/confidentialite` · `/fon/…` | Confidentialité · Alodo (23) | Comment Alodo protège vos données… (47) | 1 |
| CGU | `/cgu` · `/fon/cgu` | Conditions générales d'utilisation · Alodo (42) | Conditions générales d'utilisation d'Alodo. (43) | 1 |
| Mutuelle (exemple) | `/m/{slug}` (pas de fon) | {Nom} · Alodo (45) | Description de la Mutuelle (50) | 1 |

**Plan des H2/H3 :**

- **Accueil.** Il y a 9 H2 :
  - « Tenir la caisse, c'est un deuxième travail. », avec 3 H3 ;
  - « Prêt en 5 minutes. Promis. », avec 3 H3 ;
  - « Un groupe qui tourne bien… » ;
  - « Tout ce qu'il faut. Rien de compliqué. », avec 9 H3 : règles, saisie, calculs, reçus, rappels, espace membre, historique, bilan PDF et Mobile Money ;
  - « Votre groupe a sa façon de faire… », avec 3 H3 : rotative, épargne et association ;
  - « Construit avec des trésoriers… » ;
  - « Votre argent ne passe jamais par nous. » ;
  - « Gratuit pour commencer… » ;
  - « Vos questions, en bref. » ;
  - « On cotise, on s'entraide. ».
- **Tarifs** : « Cahier + WhatsApp, ou Alodo ? », « Questions sur le paiement », « On cotise, on s'entraide. ».
- **Sécurité** :
  - « Chacun voit ce qu'il doit voir. », avec 3 H3 : trésorier, président et membre ;
  - « Ce que nous vous promettons. », avec 4 H3 ;
  - le bandeau final.
- **FAQ** : Commencer, Argent et sécurité, Utilisation, Abonnement, « Encore une question ? ».
- **Contact** : « Écrire sur WhatsApp », « Ou laissez-nous un message ».
- **Tontine rotative** :
  - « Afi, trésorière d'une tontine de 20 membres » ;
  - « Tout ce qu'il faut, rien de plus. », avec 4 H3 ;
  - « 20 membres × 5 000 FCFA par semaine. » ;
  - « Gérez votre commission… » ;
  - « Tontine rotative » ;
  - le bandeau final.
- **Pages légales** : un H2 par rubrique.
- **Mutuelle** : « Groupes », puis un H3 par groupe.

**Liens internes sortants.** Ce sont les mêmes sur toutes les pages, via l'en-tête et le pied de page :
- Accueil, Fonctionnalités (`/#fonctionnalites`), Tarifs, Sécurité, FAQ, Contact ;
- Connexion, Inscription ;
- Mentions légales, Confidentialité, CGU ;
- le sélecteur de langue.

En plus de ce socle :
- l'accueil est la **seule** page à faire un lien vers `/tontine-rotative` ;
- `/rejoindre` ne reçoit **aucun** lien.

La page de Mutuelle n'a qu'un lien sortant, vers `/connexion`, et **aucune page du site ne fait de lien vers elle**.

**Liens cassés :** aucun. Chaque lien interne répond 200 ou redirige normalement.

### 1.3 Pages en fon

Les 10 pages fon répondent avec `lang="fon"`, mais :
- **le texte est encore en français**. Le bandeau dit « La version en fon arrive bientôt » ;
- le `title`, la meta description et le H1 sont **identiques** à ceux de la page française ;
- `og:locale` vaut `fr_FR` partout.

Pour Google, c'est du **contenu dupliqué**, déclaré comme une autre langue. Cela peut affaiblir les pages françaises.

### 1.4 Problèmes trouvés, par gravité

**Important**

1. **Pages fon indexables alors qu'elles sont en français.** Elles sont dans le sitemap, avec `hreflang="fon"` et un `canonical` vers elles-mêmes.
   - *Pourquoi c'est un problème :* Google voit 10 pages en double, avec une langue annoncée fausse.
   - *Autre point :* `fon` est un code à 3 lettres (ISO 639-3). La documentation de Google parle des codes ISO 639-1, à 2 lettres. Il faudra vérifier dans Search Console que Google l'accepte.
2. **Il manque `hreflang="x-default"`.** C'est la page à montrer quand aucune langue ne correspond, ici la française.
3. **`/inscription`, `/connexion`, `/connexion/code` et `/hors-ligne` sont indexables.** Elles n'apportent rien dans Google, et peuvent même passer devant l'accueil sur la recherche « Alodo connexion ».
4. **Les titres ne contiennent aucun mot-clé.** « Tarifs · Alodo », « Sécurité · Alodo »… Personne ne cherche « Sécurité ». Le mot « tontine » n'est que dans le titre de l'accueil et de la page Tontine rotative.
5. **Pas de données structurées.** Il n'y a ni `Organization`, ni `SoftwareApplication`, ni `FAQPage`, alors que la FAQ s'y prête parfaitement.
6. **La page de Mutuelle `/m/{slug}` est incomplète** :
   - pas de `canonical` ;
   - pas d'`og:image` quand il n'y a pas de bannière ;
   - absente du sitemap ;
   - aucun lien entrant.
   - C'est pourtant la seule page publique créée par les clients.

**Moyen**

7. **La meta description de l'accueil fait 178 caractères.** Google la coupera vers 155.
8. **Les descriptions des pages légales sont trop courtes (31 à 47 caractères), et celles de Sécurité, FAQ et Contact sont faibles (69 à 93).** Elles n'ont pas d'appel à l'action.
9. **Le H1 de `/rejoindre` est coupé.** « Votre trésorier vous invite dans » est hors du H1 : le titre lu par Google est « votre groupe sur Alodo. ». La page n'a pas non plus de H2.
10. **Le même H2 apparaît sur toutes les pages** : « On cotise, on s'entraide. », dans le bandeau final. Ce n'est pas grave, mais ce n'est pas un vrai titre de section. Mieux vaut un `<p>` mis en forme comme un titre.
11. **`/tontine-rotative` n'a qu'un lien entrant**, depuis l'accueil, et aucun depuis Tarifs ou la FAQ.
12. **Chiffres et promesses à vérifier**, à cause de la règle « aucun chiffre inventé ».
    - « Gratuit jusqu'à 15 membres » apparaît dans la description de l'accueil et sur Tarifs. `SUBSCRIPTION_FREE_MAX_MEMBERS` était **vide** dans `.env.production.example`, donc la limite n'existait pas en production.
      - ✅ **Réglé** : la valeur est maintenant `15` dans `.env.production.example` et `.env.example`, et un test vérifie que le modèle et la page Tarifs disent la même chose.
      - Sur le serveur, il faudra écrire `SUBSCRIPTION_FREE_MAX_MEMBERS=15` dans le `.env`.
      - La limite bloque seulement l'**ajout** d'un 16ᵉ membre actif. Un groupe déjà plus grand n'est pas coupé.
    - ⚠️ **Nouveau, à décider** : la page Tarifs annonce **trois** offres. L'application n'en connaît qu'**une**, à 2 000 FCFA par mois quelle que soit la taille du groupe. Les trois offres annoncées sont :
      - Gratuit, jusqu'à 15 membres ;
      - Tontine, à 2 000 FCFA, de 16 à 60 membres ;
      - Association, à 5 000 FCFA, au-delà de 60 membres.

      Rien ne limite non plus l'offre Tontine à 60 membres, ni ne réserve la caisse sociale à l'offre Association. Le site doit dire la même chose que l'application. Voir le § 2.6.
    - « Prêt en 5 minutes. Promis. », « Ce que nous vous promettons » et « Construit avec des trésoriers » sont des promesses ou des affirmations à garder seulement si elles sont vraies.
    - « Afi, trésorière d'une tontine de 20 membres » et « 20 membres × 5 000 FCFA » sont présentés comme un exemple. Il faut l'écrire clairement (« Exemple : »), pour qu'on ne croie pas à un témoignage.
13. **`/tontine-rotative` affiche « Photo à réaliser »** : un emplacement de photo visible par les visiteurs.

**Faible**

14. **`og:locale` vaut `fr_FR`.** Pour le Bénin, ce serait `fr_BJ`. Sur les pages fon, cela n'a de sens qu'une fois la traduction faite.
15. **`/profil` et `/notifications` ne sont pas dans `robots.txt`.** C'est sans effet, puisqu'elles redirigent, mais la liste serait plus cohérente.
16. **Images.** Il n'y en a qu'une sur le site, sur l'accueil. Elle est déjà bien faite : WebP, `srcset` en 420 et 840 px, `loading="lazy"`, `width`/`height` et un `alt` descriptif.
    - Les icônes sont des SVG en ligne, décoratifs.
    - Aucune image n'a d'`alt` manquant.

### 1.5 Sitemap, robots.txt, données structurées, mobile

- **`sitemap.xml`** :
  - il contient 18 adresses : les 9 pages en français et les 9 en fon, sans `/rejoindre` ;
  - aucune page privée n'y figure ✅ ;
  - les pages de Mutuelle manquent ;
  - les pages fon ne devraient pas y être tant qu'elles sont en français ;
  - il n'y a pas de `<lastmod>`, la date de dernière modification. Elle est facultative, mais utile.
- **`robots.txt`** :
  - il donne l'adresse complète du sitemap ✅, générée par Laravel depuis QA-20 ;
  - il interdit `/groupes`, `/tableau-de-bord`, `/a/` et `/admin`.
- **Données structurées** : aucune ❌. On peut ajouter trois blocs JSON-LD :
  - `Organization` (nom, logo, contact WhatsApp) ;
  - `SoftwareApplication` (catégorie « FinanceApplication », système « Web, Android, iOS via navigateur »). Il ne faut **pas** mettre de note ni d'avis tant qu'il n'y en a pas de vrais ;
  - `FAQPage` sur `/faq`, avec les questions déjà écrites.
- **Mobile** :
  - les pages pèsent **176 à 230 Ko** au total, avec le CSS, le JS, les polices et l'image : c'est léger ✅ ;
  - les polices sont servies par le site, avec `font-display: swap` : le texte s'affiche tout de suite ✅ ;
  - la seule image est en WebP et chargée en différé ✅ ;
  - rien à corriger ici. Il faudra garder ces règles pour les futures photos, dont celle de `/tontine-rotative`.

---

## Partie 2 · Propositions

### 2.1 Les choix de fond

1. **Le fon.** Tant que les textes ne sont pas traduits :
   - mettre `noindex` sur les pages `/fon/…` ;
   - les retirer du sitemap ;
   - retirer `hreflang="fon"` ;
   - garder le sélecteur de langue pour les visiteurs.
   - Le jour où une page est traduite et relue par un locuteur natif, on la réactive, page par page.
   - *Pourquoi :* une page dupliquée qui annonce une fausse langue fait plus de mal que de bien.
2. **Les recherches réelles.** Au Bénin, les gens tapent surtout des mots **français**, même quand ils parlent fon au quotidien : « tontine », « cotisation », « mutuelle », « caisse ». Les titres et descriptions des pages fon gardent donc le mot-clé français au début, suivi du texte en fon. *Pourquoi :* le moteur doit retrouver le mot tapé.
3. **Les volumes de recherche.** Je n'ai **pas** de données fiables de volume pour le Bénin. Les intentions ci-dessous sont déduites du sens des mots. Après la mise en ligne, Google Search Console montrera les vraies recherches qui mènent à Alodo. Il faudra revoir ce document au bout de 2 à 3 mois.
4. **L'action principale.** Chaque page commerciale se termine par « Créer mon groupe gratuitement », qui mène à `/inscription`. Le contact WhatsApp passe en second.
   - « Gratuitement » est maintenant exact : la création est gratuite, et l'offre gratuite va jusqu'à 15 membres.

### 2.2 Page par page

Les longueurs ont été comptées par un script. Toutes les `title` font 60 caractères au plus, et toutes les descriptions 155 au plus.

**Légende des intentions :**
- **S'informer** : la personne cherche à comprendre ;
- **Comparer** : elle hésite entre plusieurs solutions ;
- **Agir** : elle veut commencer.

#### Accueil · `/`

- **title (50)** : Application de gestion de tontine au Bénin · Alodo
- **description (155)** : Cotisations, tours et retards calculés pour votre tontine, avec reçus WhatsApp et espace membre. L'argent reste au groupe. Créez votre groupe gratuitement.
- **Mot-clé principal :** application tontine (agir).
- **Mots-clés secondaires :**
  - gérer une tontine (s'informer) ;
  - tontine Bénin (s'informer) ;
  - tontine en ligne (comparer) ;
  - suivi des cotisations (agir) ;
  - cahier de tontine (comparer : la personne cherche à remplacer son cahier).
- **Titres :**
  - H1 : « Votre tontine, sans cahier ni calculs. » On le garde, il est clair. Pour ajouter le mot-clé sans alourdir, le sous-titre en `<p>` peut dire « L'application qui tient les comptes de votre tontine ».
  - « Prêt en 5 minutes. Promis. » devient « Comment ça marche, en 3 étapes ». Voir le § 2.5.
  - « Construit avec des trésoriers, pas dans un bureau. » devient « En test avec nos premiers groupes ». C'est la même formulation que celle choisie pour le pilote (QA-01).
  - « On cotise, on s'entraide. » sort des H2.
- **Maillage :**
  - vers Tontine rotative, avec l'ancre « gérer une tontine rotative » ;
  - vers Sécurité : « pourquoi l'argent reste au groupe » ;
  - vers Tarifs : « voir les tarifs par groupe » ;
  - vers FAQ : « toutes les questions sur Alodo ».

#### Tarifs · `/tarifs`

- **title (60)** : Tarif d'une application de tontine : prix par groupe · Alodo
- **description (144)** : Un seul prix pour tout le groupe, pas par membre : gratuit jusqu'à 15 membres actifs, puis 2 000 FCFA par mois. Créez votre groupe gratuitement.
- **Mot-clé principal :** prix application tontine (comparer).
- **Mots-clés secondaires :**
  - tontine gratuite (comparer) ;
  - abonnement tontine (comparer) ;
  - cahier de tontine ou application (comparer) ;
  - tontine Mobile Money (s'informer). **Seulement quand le paiement sera disponible** : aujourd'hui, il est marqué « Bientôt ».
- **Titres :** H1 inchangé. Ajouter un H2 « Les offres » au-dessus des cartes de prix : aujourd'hui, le premier H2 vient après les cartes.
- **Maillage :**
  - vers FAQ : « questions sur l'abonnement » ;
  - vers Sécurité : « l'argent ne passe pas par Alodo » ;
  - vers Tontine rotative : « exemple d'une tontine rotative ».

#### Sécurité · `/securite`

- **title (60)** : Sécurité de votre tontine : l'argent reste au groupe · Alodo
- **description (151)** : Alodo tient les comptes, jamais la caisse. Historique impossible à effacer, droits par rôle, données protégées. Lisez comment, puis créez votre groupe.
- **Mot-clé principal :** tontine sécurisée (s'informer).
- **Mots-clés secondaires :**
  - trésorier tontine (s'informer) ;
  - transparence des cotisations (s'informer) ;
  - historique des cotisations (s'informer) ;
  - confiance tontine (comparer).
- **Titres :** l'étiquette « Garanties » et le titre « Ce que nous vous promettons. » deviennent « Comment Alodo protège votre groupe ». Les 4 H3 restent : ils décrivent des faits vérifiables dans l'application (historique non effaçable, comptes du groupe, données protégées, cadre clair).
- **Maillage :**
  - vers Confidentialité : « comment nous protégeons vos données » ;
  - vers FAQ (section Argent et sécurité) : « vos questions sur l'argent » ;
  - vers Tarifs.

#### FAQ · `/faq`

- **title (52)** : Questions sur la gestion de tontine en ligne · Alodo
- **description (147)** : Installation, argent, sécurité, abonnement : les réponses avant de commencer. Une autre question ? Écrivez-nous sur WhatsApp ou créez votre groupe.
- **Mot-clé principal :** gérer une tontine (s'informer).
- **Mots-clés secondaires :**
  - cotisations en retard (s'informer) ;
  - rappel de cotisation WhatsApp (s'informer) ;
  - ordre des tours (s'informer) ;
  - caisse sociale (s'informer).
- **Titres :** H1 « Vos questions, nos réponses. ». Les 4 H2 restent. Chaque question en H3 peut être reprise dans le bloc `FAQPage`.
- **Maillage :**
  - chaque réponse renvoie à sa page : la question sur l'argent vers Sécurité, celle sur le prix vers Tarifs, celle sur les tours vers Tontine rotative ;
  - l'ancre décrit la page, par exemple « l'ordre des tours », et jamais « cliquez ici ».

#### Contact · `/contact`

- **title (50)** : Contact : une question sur votre tontine ? · Alodo
- **description (131)** : Écrivez-nous sur WhatsApp ou laissez un message en une minute. Une personne de l'équipe Alodo vous répond. Parlons de votre groupe.
- **Mot-clé principal :** contact Alodo (agir).
- **Mots-clés secondaires :**
  - aide tontine (s'informer) ;
  - démonstration application tontine (agir) ;
  - Mutuelle Bénin (s'informer), pour les responsables de Mutuelle qui veulent en parler.
- **Titres :** inchangés.
- **Maillage :** vers FAQ, « peut-être déjà dans la FAQ », placé **avant** le formulaire.

#### Tontine rotative · `/tontine-rotative`

- **title (57)** : Tontine rotative : ordre des tours et cotisations · Alodo
- **description (153)** : Fixez l'ordre des tours, calculez le montant de chaque tour, suivez les retards et envoyez les reçus WhatsApp. Créez votre tontine rotative gratuitement.
- **Mot-clé principal :** tontine rotative (s'informer et agir).
- **Mots-clés secondaires :**
  - tour de tontine (s'informer) ;
  - ordre des tours (s'informer) ;
  - tirage au sort des tours (s'informer) ;
  - commission du tontinier (s'informer) ;
  - pénalité de retard tontine (s'informer).
- **Titres :**
  - le H1 « Gérez l'ordre des tours sans dispute. » devient « Gérez l'ordre des tours, visible par tous. ». On ne peut pas garantir qu'il n'y aura aucune dispute, mais on peut dire ce que fait Alodo ;
  - « Afi, trésorière d'une tontine de 20 membres » reste : la section « Exemple chiffré » qui suit dit déjà « 20 membres × 5 000 FCFA » ;
  - le H2 « Tontine rotative », qui répète le H1, devient « Vos questions sur la tontine rotative. ».
- **Maillage :**
  - vers Tarifs : « le prix pour un groupe de 20 » ;
  - vers FAQ : « comment changer l'ordre des tours » ;
  - **depuis** Tarifs et FAQ vers cette page.
- **Remarque pour la suite.** C'est la seule page dédiée à un type de groupe. Deux pages du même modèle pourraient suivre : « Tontine d'épargne » et « Mutuelle et caisse sociale ». Elles viseraient « caisse sociale », « association d'entraide », « mutuelle Bénin » et « gestion d'association », qui n'ont aujourd'hui aucune page. **À rédiger avec toi**, sans inventer de fonctions.

#### Rejoindre · `/rejoindre`

- **Proposition : `noindex`.** C'est une page d'arrivée pour les membres invités, pas une page à trouver sur Google.
- **title (46)** : Rejoindre le groupe de votre trésorier · Alodo
- **description (146)** : Votre trésorier vous invite sur Alodo. Voyez votre solde, vos reçus et la date de votre tour, sans mot de passe. Ouvrez le lien reçu sur WhatsApp.
- **Titres :** un H1 complet, « Votre trésorier vous invite dans votre groupe sur Alodo ». Puis un H2 « Ce que vous verrez ».

#### Mentions légales · `/mentions-legales`

- **title (24)** : Mentions légales · Alodo. Il est inchangé : personne ne cherche ces pages par mot-clé.
- **description (121)** : Éditeur, directeur de la publication, hébergement et contact du site Alodo, l'application de gestion de tontine au Bénin.

#### Confidentialité · `/confidentialite`

- **title (47)** : Confidentialité et données personnelles · Alodo
- **description (134)** : Quelles données Alodo garde, pourquoi, qui les voit et comment exercer vos droits. Une question ? Écrivez-nous depuis la page Contact.

#### CGU · `/cgu`

- **title (42)** : Conditions générales d'utilisation · Alodo
- **description (128)** : Ce que fait Alodo, pour qui, comment fonctionne l'abonnement et qui est responsable de quoi. À lire avant de créer votre groupe.

*Pour les pages légales, ni mot-clé ni maillage particulier : le pied de page suffit.*

#### Page de Mutuelle · `/m/{slug}`

Ces pages sont générées pour chaque Mutuelle.

**Ta décision : c'est le créateur de la Mutuelle qui choisit** si sa page est publique ou privée. Google ne voit que les pages publiques.

**Proposition de fonctionnement (étape 3) :**

- **Un réglage « Visibilité de la page »**, dans le formulaire de création et de modification de la Mutuelle :
  - **Privée (par défaut)** : la page reste accessible avec son lien, pour les membres à qui on l'envoie. Elle porte `noindex` et n'est pas dans le sitemap. Google ne l'affiche pas ;
  - **Publique** : la page est dans le sitemap, sans `noindex`. Google peut l'afficher, et quelqu'un qui cherche le nom de la Mutuelle la trouve.
  - *Pourquoi privée par défaut ?* Une page publique montre le nom de la Mutuelle, celui de sa responsable et la liste de ses groupes. C'est à elle de décider de le rendre public, pas à Alodo. On appelle ça la « confidentialité par défaut ».
- **Qui peut changer le réglage :** seulement le créateur de la Mutuelle (`owner_user_id`). C'est déjà lui qui peut la modifier (`MutuellePolicy`).
- **En base de données :** une colonne `is_public`, de type booléen, `false` par défaut. Les Mutuelles qui existent déjà restent donc privées tant que leur créateur ne change rien.
- **Le changement est inscrit au journal**, comme les autres modifications.
- **Texte du réglage**, sans jargon :
  - case « Afficher la page de ma Mutuelle sur Google » ;
  - aide : « Si vous cochez, toute personne qui cherche le nom de votre Mutuelle peut trouver cette page : son nom, sa description, sa responsable et la liste de ses groupes. Les montants et les membres ne sont jamais affichés. »
  - Il faudra vérifier cette dernière phrase sur la page avant de l'écrire.
- **Tests :**
  - une Mutuelle privée a `noindex` et n'est pas dans le sitemap ;
  - une publique est dans le sitemap et n'a pas `noindex` ;
  - seul le créateur peut changer le réglage.

**Balises, pour les pages publiques :**

- **title (gabarit)** : `{Nom de la Mutuelle} : groupes et règlement · Alodo`. Si le nom est trop long, on garde « {Nom} · Alodo ».
- **description (gabarit)** : `{les 110 premiers caractères de la description}. Voyez ses groupes et son règlement sur Alodo.`
- **Mot-clé principal :** le nom de la Mutuelle, plus « mutuelle » et la ville quand elles sont connues.
- **Mots-clés secondaires :** mutuelle Bénin, caisse sociale, association d'entraide. Ils servent seulement si la description de la Mutuelle les contient : on n'ajoute pas de mots que la Mutuelle n'a pas écrits.
- **À ajouter :**
  - un `canonical` ;
  - `og:image`, avec l'image Alodo quand il n'y a pas de bannière ;
  - un lien « Créer mon groupe gratuitement » en bas de page.

### 2.3 Les pages fon

On ne traduit pas les titres ici. Je ne parle pas le fon : écrire des titres moi-même serait inventer. La règle proposée est la suivante :

- **title** : mot-clé français, puis traduction fon courte, puis « · Alodo ». Par exemple, `Tontine rotative · {traduction fon} · Alodo`.
- **description** : écrite directement en fon par un locuteur natif, en gardant les mots français que les gens utilisent (« tontine », « cotisation »).
- **À faire relire par un locuteur natif** : **tous** les textes fon. Aucun n'existe encore :
  - les 10 titres et les 10 descriptions ;
  - les H1 et les H2 ;
  - le bandeau « La version en fon arrive bientôt ».

### 2.4 Ce que l'étape 3 changerait dans le code

Si tu es d'accord :

1. `Site::PAGES` : nouveaux titres et descriptions en français. Le layout cesse d'ajouter « · Alodo » lui-même quand le titre le contient déjà.
2. `site/layout.blade.php` :
   - `noindex` et pas de `hreflang` sur les pages fon non traduites ;
   - `hreflang="x-default"` ;
   - `og:locale` en `fr_BJ`.
3. `noindex` sur `/inscription`, `/connexion`, `/connexion/code`, `/hors-ligne` et `/rejoindre`.
4. `sitemap.xml` : seulement les pages françaises, plus les pages de Mutuelle, avec `<lastmod>`.
5. JSON-LD :
   - `Organization` et `SoftwareApplication` sur l'accueil ;
   - `FAQPage` sur `/faq`.
6. Les titres : le H1 de `/rejoindre`, les H2 renommés et le bandeau final sorti des H2.
7. Le maillage interne listé ci-dessus.
8. La page de Mutuelle :
   - le réglage public ou privé (migration `is_public`, formulaire, journal) ;
   - `noindex` et absence du sitemap quand elle est privée ;
   - `canonical`, `og:image` et lien vers l'inscription.
9. Les tests :
   - un test vérifie que chaque `title` fait 60 caractères au plus et chaque description 155 au plus ;
   - un autre vérifie qu'il y a un seul H1 par page, et que le sitemap ne contient aucune page `noindex`.
10. Le remplacement des promesses (§ 2.5).

**Décidé :**
- la limite gratuite est de 15 membres ;
- les promesses sont remplacées (§ 2.5) ;
- les pages de Mutuelle sont publiques ou privées au choix du créateur.

**Décidé aussi :** la page Tarifs passe à deux offres (§ 2.6). Tout est fait sur la branche `feat/seo-etape-3`.

## 2.5 · Les promesses, remplacées par des faits

**La règle.** On décrit ce que fait Alodo, ce qu'on peut vérifier dans l'application, et pas un résultat qu'on ne contrôle pas. Les phrases qui décrivent un fait de conception restent, comme « Alodo ne touche jamais l'argent du groupe » : c'est vrai, puisque l'application ne gère pas la caisse.

| Où | Aujourd'hui | Proposition | Pourquoi |
|---|---|---|---|
| Accueil, « Comment ça marche » | Prêt en 5 minutes. Promis. | Comment ça marche, en 3 étapes | La durée dépend de chacun, alors que les 3 étapes sont un fait |
| Accueil, groupes pilotes | Construit avec des trésoriers, pas dans un bureau. | En test avec nos premiers groupes | Le pilote commence à peine |
| Accueil, fonctionnalités | Les totaux sont toujours justes, à jour, sans calculatrice | Les totaux sont calculés par Alodo à chaque saisie | Un total dépend de ce qui est saisi |
| Accueil et Tontine rotative | Alodo gère l'ordre des tours sans dispute / Gérez l'ordre des tours sans dispute. | Alodo fixe l'ordre des tours et le montre à tous / Gérez l'ordre des tours, visible par tous. | On ne peut pas garantir l'absence de dispute, mais on peut dire que l'ordre est visible |
| Sécurité | étiquette « Garanties », titre « Ce que nous vous promettons. » | Comment Alodo protège votre groupe | Les 4 points sont des faits, pas des promesses |
| Tarifs, offre gratuite | Tout l'essentiel, pour toujours. | Tout l'essentiel pour démarrer. | « Pour toujours » engage sur un avenir qu'on ne connaît pas |
| Tarifs, offre Tontine | Moins que le prix d'un cahier et d'un stylo par mois. | À garder seulement si le prix d'un cahier et d'un stylo dépasse vraiment 2 000 FCFA. Sinon : « Un prix pour tout le groupe, pas par membre. » | C'est une comparaison chiffrée à vérifier |

Ces phrases restent, parce que ce sont des faits ou des règles qu'on applique :
- « Alodo ne touche jamais l'argent », « Votre argent ne passe jamais par nous », « Il ne tient jamais la caisse » ;
- « Nous ne vendons jamais vos données ». C'est un engagement de la politique de confidentialité : il doit rester vrai dans les CGU.

## 2.6 · À décider : les offres de la page Tarifs

**Le problème.** La page Tarifs annonce trois offres, mais l'application n'en applique qu'une, à 2 000 FCFA par mois, quel que soit le nombre de membres.

**Deux choix possibles :**
1. **Simplifier le site maintenant** (recommandé pour le pilote). Deux offres seulement :
   - « Gratuit, jusqu'à 15 membres » ;
   - « Abonnement, 2 000 FCFA par mois pour tout le groupe ».
   - L'offre Association reviendra quand l'application saura la gérer.
   - C'est rapide, et c'est exact.
2. **Construire les trois offres dans l'application** : prix selon le nombre de membres, et caisse sociale réservée à l'offre Association.
   - C'est un vrai chantier, avec des règles à écrire (que se passe-t-il à 61 membres ?) et des tests.

