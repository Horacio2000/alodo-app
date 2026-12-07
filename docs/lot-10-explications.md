# Lot 10 expliqué : le site vitrine dans l'application

Tu voulais « associer les deux » : c'est fait. Le site vitrine (la page d'accueil publique, les tarifs, la FAQ…) vit **dans la même application Laravel** que l'app de gestion des tontines. Même marque, mêmes couleurs, mêmes polices, et les boutons mènent directement à `/inscription` et `/connexion`.

Lis ce document avec le code ouvert à côté dans VS Code.

## 1. Pourquoi dans Laravel et pas un site séparé ?

On aurait pu faire un site à part (avec Astro, WordPress…). J'ai choisi Laravel pour quatre raisons :

- **Un seul projet à déployer** : un serveur, un nom de domaine, un certificat HTTPS.
- **Une seule charte** : les couleurs `rouge`, `encre`, `brume`… sont déjà définies dans `resources/css/app.css` (lot 1). Le site les réutilise, il ne peut pas « dériver ».
- **Le formulaire de contact** peut écrire dans la base de données et tu lis les messages dans l'admin, sans service externe.
- **Les tests** : les pages du site sont testées comme le reste (`php artisan test`).

Le prix : le site dépend de l'app. Si l'app tombe, le site tombe aussi. Pour un début, c'est acceptable.

## 2. Les adresses (routes) : `routes/web.php` et `app/Support/Site.php`

### `app/Support/Site.php`
C'est la **liste de référence** des pages, dans la constante `PAGES` :

```php
'tarifs' => ['tarifs', 'Tarifs', 'Description pour Google…'],
```

Chaque ligne = une clé, un chemin d'URL, un titre (onglet du navigateur) et une description (ce que Google affiche sous le lien). Ajouter une page = ajouter une ligne ici + créer la vue `resources/views/site/<clé>.blade.php`.

La classe a aussi de petites fonctions utiles :
- `Site::url('tarifs')` donne `/tarifs`, ou `/fon/tarifs` si on est sur la version fon. Ainsi, un visiteur qui navigue en fon **reste** en fon.
- `Site::whatsapp()` fabrique le lien `https://wa.me/229…?text=Bonjour Alodo…`. Le message est encodé avec `rawurlencode` (les espaces et accents deviennent `%20`, `%C3%A8`…), sinon WhatsApp couperait le texte.
- `Site::founderPlacesLeft()` : le nombre de places fondateur, ou `null`.
- `Site::icon('check')` : lit le fichier `resources/svg/site/check.svg` et le colle dans la page (voir §5). **Sécurité** : le nom est vérifié avec `/^[a-z0-9-]+$/`. Sans ça, quelqu'un pourrait demander `../../.env` et lire tes secrets. Un test le vérifie.

### `routes/web.php`
Au lieu d'écrire 20 routes à la main, une **boucle** parcourt `Site::PAGES` deux fois : une fois sans préfixe (français), une fois avec `fon`. Résultat : `/tarifs` et `/fon/tarifs` affichent la même vue, seule la langue change. Les noms de routes : `home` (accueil), `site.tarifs`, `site.fon.tarifs`…

Autres routes :
- `POST /contact` et `POST /fon/contact` : le formulaire, limité à **5 envois par minute** (`throttle:5,1`) contre le spam.
- `GET /sitemap.xml` : le plan du site pour Google.
- `GET /admin/messages` et `POST /admin/messages/{message}/traite` : lire et classer les messages (réservé à l'admin, comme le reste de `/admin`).

## 3. Le contrôleur : `app/Http/Controllers/SiteController.php`

- `show()` : règle la langue (`app()->setLocale`) et affiche la vue de la page. Très court, car tout le contenu est dans les vues.
- `contact()` : traite le formulaire, en quatre étapes :
  1. **Le piège à robots (honeypot)** : le formulaire contient un champ `site_web` caché aux humains. Les robots remplissent tous les champs ; si celui-ci est rempli, on fait semblant que tout va bien mais on n'enregistre rien. Plus simple qu'un CAPTCHA et sans gêne pour les visiteurs.
  2. **La validation** : nom, numéro, taille du groupe (une des valeurs de `ContactMessage::GROUP_SIZES`), message (2 000 caractères max).
  3. **Le numéro** passe par `Phone::normalize` (lot 2) : `01 97 00 00 01` devient `+2290197000001`. Un numéro non béninois est refusé avec un message clair.
  4. On enregistre et on redirige vers `/contact#formulaire` avec un message « Merci ! ». Le `#formulaire` ramène le visiteur au bon endroit de la page.
- `sitemap()` : liste les pages françaises, sauf `/rejoindre` (page utile seulement avec une invitation, inutile dans Google).

## 4. Les messages de contact

- `database/migrations/2026_12_10_000001_create_contact_messages_table.php` : la table `contact_messages` (nom, téléphone, taille du groupe, message, langue, `handled_at`). `handled_at` vide = pas encore traité.
- `app/Models/ContactMessage.php` : le modèle, avec `GROUP_SIZES` (les choix du menu déroulant) et `groupSizeLabel()` pour afficher « De 16 à 60 membres » au lieu de `16-60`.
- `app/Http/Controllers/AdminController.php` : `messages()` affiche les messages, **non traités en premier** (`orderByRaw('handled_at is not null')`), 30 par page. `markMessageHandled()` les classe.
- `resources/views/admin/messages.blade.php` + l'onglet « Messages » dans `admin/_nav.blade.php`. Chaque message a un bouton pour répondre directement sur WhatsApp.

⚠️ Pense à lancer `php artisan migrate` sur ta base PostgreSQL pour créer la table (**pas** `migrate:fresh`, qui efface tout).

## 5. L'apparence

### `resources/css/app.css`
J'ai ajouté une couche « site » à la fin, avec des classes réutilisables tirées de Figma :
- `.site-conteneur` : largeur max 1200 px, centrée, avec des marges sur mobile.
- `.site-section` : l'espace vertical entre les sections (64 px mobile, 112 px ordinateur).
- `.titre-xl`, `.titre-l`, `.titre-m`, `.texte-l`, `.etiquette` : les styles de texte du design system Fondations.
- `.site-carte` : les cartes. Elles ont `h-full`, donc **toutes les cartes d'une même rangée ont la même hauteur** (règle des maquettes).
- `.a-remplir` : fond sable pour les textes entre crochets `[..]` qu'il te reste à compléter. Tu les vois tout de suite sur la page.

### Les icônes : `resources/svg/site/*.svg`
44 icônes exportées de Figma. Elles sont **collées directement dans le HTML** au lieu d'être chargées comme images. Pourquoi ? Chaque image = une requête réseau en plus, et en 3G au Bénin chaque requête coûte du temps. Les icônes d'une seule couleur utilisent `currentColor` : elles prennent la couleur du texte autour (`text-rouge`, `text-vert`…).

### Les composants Blade : `resources/views/components/site/`
Un composant, c'est un morceau de page réutilisable qu'on appelle comme une balise : `<x-site.question question="…">`.
- `layout.blade.php` : le squelette commun à toutes les pages. Il contient :
  - les balises SEO (titre, description, `canonical`, `hreflang` fr/fon) ;
  - les balises Open Graph, pour le joli aperçu quand on partage le lien sur WhatsApp ou Facebook ;
  - le lien « Aller au contenu » pour les lecteurs d'écran ;
  - le bandeau « La version en fon arrive bientôt » ;
  - le bouton WhatsApp flottant ;
  - le script de mesure d'audience, seulement s'il est configuré.
- `en-tete.blade.php` : le menu. Sur ordinateur, les liens ; sur mobile, seulement le logo et ☰, qui ouvre un menu plein écran (Accueil en premier, sélecteur FR/Fon, WhatsApp, puis Connexion et Créer mon groupe en bas).
- `pied-de-page.blade.php` : le pied de page. Les réseaux sociaux n'apparaissent que si leur adresse est remplie.
- `question.blade.php` : une question de FAQ en `<details>`. C'est une balise HTML qui s'ouvre et se ferme **sans JavaScript** : ça marche même sur un vieux téléphone.
- `appel-final.blade.php` : la bande rouge « Créez votre groupe » en bas des pages.
- `places-fondateur.blade.php` : le compteur « Il reste N places sur 30 », affiché **seulement si le nombre est réel**.
- `image-a-realiser.blade.php` : un cadre « Photo à réaliser » à la place des vraies photos.
- `titre-section`, `icone`, `fleche`, `ecouter-fon` : petits morceaux de mise en page.

### Les pages : `resources/views/site/`
Les textes viennent des maquettes Figma et du document de textes. Respectant les règles posées avec toi :
- **Pas de faux témoignages** : à la place, le bloc « Groupes pilotes, construit avec des trésoriers ».
- Le paiement Mobile Money dans l'app est marqué **« Bientôt »**.
- La page **Tontine rotative** a le bloc commission (exemple 12 × 5 000 F = 60 000 F), et la FAQ a la question sur la commission.
- La page **Rejoindre** : la recherche par numéro de téléphone n'est pas encore construite. Le champ est désactivé, avec une explication : les membres utilisent leur lien WhatsApp personnel (`/a/…`, lot 7).
- `mentions-legales`, `confidentialite`, `cgu` partagent `_legal.blade.php`, avec des sections à compléter.
- `welcome.blade.php` (la page par défaut de Laravel) est supprimée.

### `resources/js/site.js` (1 Ko)
Le seul JavaScript du site :
- ouvrir et fermer le menu mobile (avec la touche Échap, et en bloquant le défilement derrière) ;
- la recherche dans la FAQ. Elle ignore les accents : « securite » trouve « sécurité ».

Il est ajouté dans `vite.config.js`.

**Poids** : la page d'accueil fait environ 80 Ko de HTML, plus 11 Ko de CSS compressé. On est loin de la limite de 500 Ko.

## 6. Les réglages : `config/alodo.php` et `.env`

Un nouveau bloc `site` lit ces variables (ajoutées **vides** dans `.env.example` et `.env.production.example`, car rien de secret) :

| Variable | Rôle |
|---|---|
| `SITE_WHATSAPP` | Ton numéro WhatsApp avec l'indicatif, chiffres seulement (229…) |
| `SITE_FOUNDER_PLACES_LEFT` | Places fondateur restantes. Vide = compteur caché |
| `SITE_FACEBOOK_URL`, `SITE_TIKTOK_URL` | Réseaux sociaux du pied de page |
| `SITE_ANALYTICS_SRC`, `SITE_ANALYTICS_DOMAIN` | Mesure d'audience légère (Plausible ou Umami). Vide = aucune |

Remplis-les dans ton `.env`, puis `php artisan config:clear`.

## 7. Les tests : `tests/Feature/SiteVitrineTest.php`

12 tests :
- chaque page répond et montre son texte clé ;
- l'accueil mène à l'inscription et à la connexion ;
- les pages fon existent avec leur bandeau ;
- le lien WhatsApp ;
- le compteur fondateur caché par défaut ;
- le formulaire : enregistrement, refus d'un mauvais numéro, piège à robots, langue fon gardée ;
- l'admin seul lit les messages ;
- le sitemap ;
- le refus d'une icône au nom suspect.

Le test de l'admin a d'ailleurs trouvé un vrai bug avant toi : une ligne `use` manquait dans `AdminController`, la page plantait. **218 tests passent**, et la CI GitHub est verte.

## 8. Ce qui reste ouvert

1. **Les textes entre crochets** `[..]` (nom de la startup, adresse, chiffres…) : à remplir, ils sont surlignés en sable.
2. **Les prix de la page Tarifs** (Gratuit / 2 000 F / 5 000 F) suivent la maquette, mais le prix de l'abonnement dans l'app est encore provisoire. Il faut aligner les deux quand tu décides.
3. **La recherche par numéro** sur la page Rejoindre n'est pas construite.
4. **Pages manquantes** : Guides, À propos, Ambassadeurs (marquées « bientôt » dans le pied de page, sans lien).
5. **Les traductions en fon** : la structure est prête, les textes non.
6. **Les photos** sont à prendre (cadres « Photo à réaliser »).
7. **Les textes légaux** doivent être relus par un juriste.
8. Les liens « Découvrir » des groupes d'épargne et des associations mènent pour l'instant à la FAQ et aux Tarifs, faute de pages dédiées.

Et les décisions qui t'attendent toujours : le **fournisseur SMS** (il bloque le pilote), le **prix de l'abonnement**, et **ce qui se passe à l'expiration** d'un abonnement.
