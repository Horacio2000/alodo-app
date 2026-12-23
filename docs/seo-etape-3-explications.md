# SEO, étape 3 : ce qui a changé, fichier par fichier

Branche `feat/seo-etape-3`, partie de `docs/seo`. Les propositions et leurs raisons sont dans `docs/seo.md`. Ce document explique **comment** elles ont été codées.

## 1. La limite gratuite et la page Tarifs

### `.env.production.example` et `.env.example`
- `SUBSCRIPTION_FREE_MAX_MEMBERS=15`.
- Avant, la valeur était vide, donc il n'y avait aucune limite. Le site annonçait pourtant « Gratuit jusqu'à 15 membres ».
- Ce n'est pas un secret, donc il a sa place dans les modèles.
- **Sur le serveur**, il faut écrire la même ligne dans le vrai `.env`.

### `resources/views/site/tarifs.blade.php`
- Deux cartes au lieu de trois : **Gratuit**, jusqu'à 15 membres actifs, et **Abonnement**, 2 000 FCFA par mois pour tout le groupe.
- *Pourquoi ?* L'application n'a qu'un prix (`config/alodo.php`, `subscription.monthly_fcfa`), et rien n'y limitait l'offre à 60 membres. Le site doit dire ce que fait l'application.
- Un H2 `Les offres` est ajouté avec la classe `sr-only` :
  - invisible à l'écran, il est lu par Google et par les lecteurs d'écran ;
  - ainsi le premier titre de la page qui suit le H1 décrit bien les cartes.
- Les questions sur le dépassement de 15 membres ne parlent plus de « l'offre Tontine ».

## 2. Les promesses remplacées par des faits

Fichiers : `accueil`, `securite`, `tontine-rotative`, `tarifs` et le composant `appel-final`.

**La règle :** on écrit ce que l'application fait, et pas un résultat qu'on ne contrôle pas.

| Avant | Après |
|---|---|
| « sans dispute » | « visible par tous » |
| « Promis » | « Comment ça marche, en 3 étapes » |
| « Prêt en 5 minutes » (bandeau final) | « Reçus WhatsApp » |

Les phrases qui décrivent un fait de conception restent, comme « Alodo ne touche jamais l'argent ».

**Test :** `test_aucune_promesse_sur_le_site` parcourt le texte de toutes les pages et refuse une liste de mots, par exemple « Promis » ou « pour toujours ». Si quelqu'un réécrit une promesse plus tard, le test échoue.

## 3. Titles, descriptions, langues

### `app/Support/Site.php`
- `PAGES` contient maintenant, pour chaque page :
  - le **title complet**, avec la marque à la fin, comme « Application de gestion de tontine au Bénin · Alodo » ;
  - la **description** ;
  - un 4ᵉ champ, `indexable`. Il vaut `false` pour `/rejoindre`, une page d'arrivée pour les invités.
- `FON_TRANSLATED` est la liste des pages déjà traduites en fon. Elle est vide aujourd'hui.
- `Site::indexable($page, $locale)` répond à une question : Google peut-il afficher cette page ?
  - Oui seulement si la page est indexable, **et** si elle est en français ou déjà traduite en fon.
  - Une seule fonction sert au layout et au sitemap, donc les deux ne peuvent pas se contredire.

### `resources/views/components/site/layout.blade.php`
- **Page indexable :**
  - `hreflang="fr"`, plus `hreflang="x-default"`, la page à montrer quand aucune langue ne correspond ;
  - `hreflang="fon"` seulement quand la page est traduite.
- **Sinon :** `<meta name="robots" content="noindex">`.
  - *Pourquoi ?* Une page fon encore en français est vue comme un **doublon** de la page française, et un doublon fait du tort aux deux pages.
- `og:locale` devient `fr_BJ`, pour du français du Bénin.

### `resources/views/components/layout.blade.php` (écrans de l'application)
- Il y a une nouvelle option, `indexable`, qui vaut `false` par défaut.
- Toutes les pages de l'application ont donc `noindex` : connexion, inscription, espace connecté.
  - *Pourquoi par défaut ?* Un nouvel écran sera protégé sans qu'on y pense.
- `offline.blade.php` a son propre `<head>`, donc il reçoit son `noindex` directement.

### `app/Http/Controllers/SiteController.php`
- **Le sitemap** liste seulement les pages où `Site::indexable` est vrai, plus les Mutuelles publiques.
- Chaque adresse a son `<lastmod>`.
- **`robots.txt`** interdit aussi `/profil` et `/notifications`.

## 4. Titres et liens internes
- **`/rejoindre` :** toute la phrase est dans le H1. La 1ʳᵉ partie est un `<span>` avec le même style qu'avant, donc l'écran ne change pas.
- **Bandeau rouge de fin de page :** « On cotise, on s'entraide. » passe de `<h2>` à `<p>`. Ce n'est pas un titre de section.
- **Liens internes :**
  - des liens dans le texte, avec des ancres qui disent où ils mènent, par exemple « pourquoi l'argent ne passe pas par Alodo » et jamais « cliquez ici » ;
  - pages concernées : Tarifs, Sécurité, FAQ, Contact et Tontine rotative.
- **FAQ :** une nouvelle question, « Comment est fixé l'ordre des tours ? ». La réponse est vraie : tirage ou ordre manuel, voir `TurnController`.

## 5. Données structurées (JSON-LD)

### `resources/views/components/site/donnees-structurees.blade.php`
Ce composant écrit un bloc `<script type="application/ld+json">`. C'est la même information que la page, mais écrite pour les moteurs de recherche.

- **La CSP ne le bloque pas.** Ce n'est pas du JavaScript : le navigateur ne l'exécute jamais.
- **`JSON_HEX_TAG`** transforme `<` en `\u003C`. Un texte qui contiendrait `</script>` ne peut donc pas fermer la balise et injecter du code.
- **Sur l'accueil :**
  - `Organization` : nom, adresse, logo, et contact WhatsApp s'il est configuré ;
  - `SoftwareApplication` : offre gratuite à 0 XOF.
  - **Aucune note ni aucun avis inventé.**
- **Sur la FAQ :** `FAQPage` reprend les questions de la page. Les liens sont retirés des réponses avec `strip_tags`.
  - *À savoir :* depuis 2023, Google n'affiche plus les questions en « résultat enrichi » pour la plupart des sites. Le bloc reste utile pour que les moteurs comprennent la page.
- `SecurityHardeningTest` accepte maintenant `application/ld+json` à côté de `application/json`. Ce sont deux blocs de données, jamais exécutés.

## 6. La Mutuelle publique ou privée

| Fichier | Changement |
|---|---|
| `database/migrations/2026_12_23_000001_add_is_public_to_mutuelles.php` | colonne `is_public`, `false` par défaut : les Mutuelles existantes restent privées |
| `app/Models/Mutuelle.php` | `is_public` dans `Fillable`, converti en booléen (`casts`) |
| `app/Http/Requests/MutuelleRequest.php` | `is_public` : booléen facultatif |
| `MutuelleController` | `$request->boolean('is_public')` : une case décochée n'envoie rien, ce qui donne `false` |
| `MutuelleService` | enregistre `is_public`. Un changement est inscrit au journal (`changed` contient `is_public`) |
| `mutuelles/_form.blade.php` | la case « Afficher la page de ma Mutuelle sur Google », avec une aide qui dit exactement ce qui devient public |
| `mutuelles/public.blade.php` | `noindex` si privée ; `canonical`, `og:image` (bannière, ou image Alodo par défaut), title et description ; bloc « Créer mon groupe gratuitement » en bas |

**Qui peut changer la case ?** Seulement le créateur, grâce à la `MutuellePolicy` qui existait déjà. Un test vérifie qu'un intrus reçoit 403.

## 7. Les tests

| Fichier | Ce qu'il vérifie |
|---|---|
| `tests/Feature/SeoTest.php` (10 tests) | deux offres ; aucune promesse ; title ≤ 60 et description ≤ 155 sur chaque page ; titles tous différents ; un seul H1 ; fon en `noindex` ; pages de connexion en `noindex` ; sitemap sans aucune page `noindex` ; H1 et H2 ; liens internes ; JSON-LD de l'accueil et de la FAQ |
| `tests/Feature/MutuelleVisibilityTest.php` (5 tests) | privée par défaut ; publique sur choix ; journal ; seul le créateur ; texte du formulaire |
| `ProductionReadinessTest` | la limite de 15 dans le modèle de production correspond au texte de la page Tarifs |

Deux anciens tests ont été mis à jour, parce que le comportement voulu a changé :
- QA-20 : le sitemap n'a plus de page fon ;
- Tarifs : on cherche « Abonnement » au lieu de « Association ».

**Résultats :**
- 336 tests passent, et Pint aussi ;
- le build passe ;
- les 18 tests e2e passent, dont axe (accessibilité) et la console sans erreur CSP ;
- vérification à l'œil à 390 px sur Tarifs et Rejoindre.
