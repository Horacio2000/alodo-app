# SEO d'Alodo : audit et propositions

**Ce document ne change aucun code.** Il prépare l'étape 3, qui attend ton accord.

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
    - « Gratuit jusqu'à 15 membres » apparaît dans la description de l'accueil et sur Tarifs. Or `SUBSCRIPTION_FREE_MAX_MEMBERS` est **vide** dans `.env.production.example` : en production, la limite n'existe pas aujourd'hui. Le site et l'application doivent dire la même chose.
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
   - Le mot « gratuitement » n'est juste que s'il existe vraiment une offre gratuite. Voir le problème 12.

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
  - « Prêt en 5 minutes. Promis. » devient « Comment ça marche ».
  - « Construit avec des trésoriers, pas dans un bureau. » devient « Testé avec nos groupes pilotes ».
  - « On cotise, on s'entraide. » sort des H2.
- **Maillage :**
  - vers Tontine rotative, avec l'ancre « gérer une tontine rotative » ;
  - vers Sécurité : « pourquoi l'argent reste au groupe » ;
  - vers Tarifs : « voir les tarifs par groupe » ;
  - vers FAQ : « toutes les questions sur Alodo ».

#### Tarifs · `/tarifs`

- **title (60)** : Tarif d'une application de tontine : prix par groupe · Alodo
- **description (141)** : Un seul prix pour tout le groupe, pas un prix par membre. Comparez l'offre gratuite et l'offre Tontine, puis créez votre groupe gratuitement.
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
- **Titres :** « Ce que nous vous promettons. » devient « Nos engagements ». Les 4 H3 restent, à condition que chaque affirmation soit vraie dans l'application.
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
  - « Afi, trésorière… » devient « Exemple : une tontine de 20 membres » ;
  - le H2 « Tontine rotative », qui répète le H1, devient « Créer votre tontine rotative ».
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

- **title (gabarit)** : `{Nom de la Mutuelle} : groupes et règlement · Alodo`. Si le nom est trop long, on garde « {Nom} · Alodo ».
- **description (gabarit)** : `{les 110 premiers caractères de la description}. Voyez ses groupes et son règlement sur Alodo.`
- **Mot-clé principal :** le nom de la Mutuelle, plus « mutuelle » et la ville quand elles sont connues.
- **À ajouter :**
  - un `canonical` ;
  - `og:image`, avec l'image Alodo quand il n'y a pas de bannière ;
  - la page dans le sitemap, si la Mutuelle le veut. Il faudra peut-être une case « page visible sur Google » ;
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
8. La page de Mutuelle : `canonical`, `og:image` et lien vers l'inscription.
9. Les tests :
   - un test vérifie que chaque `title` fait 60 caractères au plus et chaque description 155 au plus ;
   - un autre vérifie qu'il y a un seul H1 par page, et que le sitemap ne contient aucune page `noindex`.

**À décider par toi avant l'étape 3 :**
- la limite gratuite (15 membres ou pas) ;
- les phrases « Promis » et « Ce que nous vous promettons » ;
- l'indexation des pages de Mutuelle.
