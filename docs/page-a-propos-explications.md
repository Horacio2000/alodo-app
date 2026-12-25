# Page À propos : explications

Branche `feat/page-a-propos`. La page est à l'adresse `/a-propos`, et le lien « À propos » du pied de page y mène. Avant, il affichait « bientôt ».

## Le texte

L'histoire part de ton récit :
- ta mère, militante dans des groupes de tontine, à Lokossa et à Cotonou ;
- les cahiers des responsables et les points difficiles ;
- les agences de Mutuelle avec leurs cahiers et leurs feuilles Excel, et les responsables qui t'ont confié leurs difficultés.

**Tes choix sont respectés :**
- pas de photo, et un test le vérifie ;
- ton nom seul ;
- rien sur le pays où tu vis.

**L'appel à l'action :** une section « À vous », avec le bouton « Créer mon groupe gratuitement », un lien vers les Guides et ta signature avec un lien WhatsApp. Le titre est une question (« Et si votre prochain point de réunion se faisait sans recompter ? ») plutôt qu'une promesse chiffrée. C'est la même règle que sur le reste du site.

## Fichiers

- **`app/Support/Site.php`** : une nouvelle entrée `a-propos` dans `PAGES` :
  - title de 60 caractères ;
  - description de 139 caractères.

  Les routes fr et fon, le sitemap et le `noindex` du fon se font tout seuls.
- **`resources/views/site/a-propos.blade.php`** : la page, faite avec les composants du design system (étiquette, titres, cartes, appel final).
- **`resources/views/components/site/pied-de-page.blade.php`** : « À propos » devient un vrai lien. Seul « Ambassadeurs » reste en « bientôt ».

## Tests

- **`tests/Feature/AProposTest.php`** vérifie :
  - que les villes, la Mutuelle et ta signature sont là ;
  - qu'il y a l'appel à l'action ;
  - qu'il n'y a aucune image ;
  - que le pied de page mène bien à la page.
- **Les tests du site couvrent aussi la page**, parce qu'ils parcourent `Site::PAGES` :
  - longueur du title et de la description ;
  - un seul H1 ;
  - aucune promesse ;
  - sitemap.

**Résultats :**
- 344 tests passent ;
- axe ne trouve aucune erreur d'accessibilité, sur téléphone comme sur ordinateur ;
- la console du navigateur ne montre aucune erreur.
