# Page Guides : explications

Branche `feat/page-guides`. La page est à l'adresse `/guides`, et le lien « Guides » du pied de page y mène. Avant, il affichait « bientôt ».

## Ce que contient la page

Il y a six guides courts, chacun avec ses étapes numérotées et un encadré « Bon à savoir » :

1. Créer son groupe ;
2. Ajouter les membres ;
3. Noter une cotisation ;
4. Fixer l'ordre des tours ;
5. Tenir la caisse sociale ;
6. Noter une cotisation sans réseau.

**La règle d'écriture :** chaque bouton est cité entre « », **exactement comme il est écrit dans l'application**. Pour ça, j'ai relevé les libellés dans les vues avant d'écrire : `auth/register`, `groups/create`, `members/show`, `contributions/*`, `turns/edit`, `groups/rules`, `social-fund/show` et `offline`.

## Fichiers

- **`app/Support/Site.php`** : une nouvelle entrée `guides` dans `PAGES`. Les routes fr et fon, le sitemap, le title, la description et le `noindex` du fon se font tout seuls.
- **`resources/views/site/guides.blade.php`** :
  - **Les données d'abord.** Les guides sont un tableau PHP (`$guides`), puis une seule boucle les affiche. Pour ajouter un 7ᵉ guide, on ajoute une entrée au tableau, sans toucher à la mise en page.
  - **La petite fonction `$b`** met un nom de bouton en gras entre « ». Elle passe le texte dans `e()`, qui échappe les caractères spéciaux : même un libellé avec une apostrophe s'affiche sans risque.
  - **Une ancre par guide**, par exemple `/guides#caisse-sociale`. Le président peut envoyer à son trésorier le lien direct vers le bon guide sur WhatsApp.
  - **Le sommaire** est une `<nav aria-label="Sommaire des guides">`. Les lecteurs d'écran l'annoncent comme un menu.
- **`resources/views/components/site/pied-de-page.blade.php`** : « Guides » devient un vrai lien.

## Tests (`tests/Feature/GuidesTest.php`)

- La page affiche bien six guides, chacun avec son ancre et sa ligne dans le sommaire.
- **Les boutons cités existent toujours dans l'application.** Le test ouvre chaque vue concernée et y cherche le libellé, par exemple « Tirer au sort » dans `turns/edit`. Si un jour quelqu'un renomme un bouton, le test échoue et rappelle de mettre le guide à jour. Ainsi, le guide ne peut pas mentir sans qu'on le sache.
- Le pied de page mène aux guides, sans la mention « bientôt ».
- **Les tests du site couvrent aussi la page**, parce qu'ils parcourent `Site::PAGES` :
  - longueur du title et de la description ;
  - un seul H1 ;
  - aucune promesse ;
  - le sitemap.

**Résultats :**
- 342 tests passent ;
- axe ne trouve aucune erreur d'accessibilité, sur téléphone comme sur ordinateur ;
- la console du navigateur ne montre aucune erreur.
