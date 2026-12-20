# Lot 13 : la carte « Premiers pas » du tableau de bord

Ta question du 20/12/2026 : inciter à créer une Mutuelle avant le groupe, avec un message sur le tableau de bord.

## Le choix : conseiller, pas imposer

Le cahier des charges dit que la Mutuelle est facultative (RM-30). Une présidente qui n'a qu'une seule tontine ne doit pas être bloquée par une étape de plus. On **conseille** donc la Mutuelle d'abord, avec un lien pour passer directement au groupe.

## Ce qu'on voit, selon la situation

| Situation | Ce qui s'affiche |
|---|---|
| Nouveau compte (ni groupe, ni Mutuelle) | Carte « Premiers pas » : 1. Créez votre Mutuelle (bouton rouge), 2. Créez votre premier groupe (avec « Une seule tontine ? Passer directement à cette étape »). Le bouton « + Mutuelle » devient rouge, « + Groupe » passe en contour. |
| Une Mutuelle, aucun groupe | « Votre Mutuelle Nonvignon est prête » + bouton « Créer un groupe », qui ouvre le formulaire avec la Mutuelle déjà choisie. |
| Présidente de groupes, sans Mutuelle | Petit bandeau « Rassemblez vos groupes sous une Mutuelle » avec « Créer ma Mutuelle » et « Plus tard ». |
| Mutuelle et groupes | Rien : la carte disparaît. |

Un trésorier ou un simple membre ne voit pas le bandeau : seul un président peut rattacher un groupe à une Mutuelle.

## Fichier par fichier

**`app/Http/Controllers/DashboardController.php`**
- La méthode privée `firstSteps()` choisit la situation (`debut`, `mutuelle_vide`, `conseil_mutuelle` ou `null`) à partir des groupes et des Mutuelles déjà chargés pour la page : aucune requête en plus.
- `dismissMutuelleHint()` enregistre la date à laquelle on a cliqué « Plus tard ».

**`database/migrations/2026_12_20_000002_add_mutuelle_hint_dismissed_at_to_users.php`**
- Ajoute `users.mutuelle_hint_dismissed_at`. Pourquoi sur le compte et pas dans un cookie ? Un cookie est propre à un téléphone : le bandeau reviendrait sur chaque nouvel appareil ou après un nettoyage du navigateur.

**`resources/views/dashboard/_premiers-pas.blade.php`** (nouveau)
- Un `@include` partiel : la page du tableau de bord reste courte et lisible.
- Les étapes numérotées utilisent les couleurs du design system (rouge pour l'étape à faire, brume pour la suivante, vert pour l'étape faite).
- « Plus tard » est un petit formulaire POST, pas un simple lien : une action qui modifie des données passe toujours par POST (avec le jeton CSRF), jamais par GET.

**`resources/views/dashboard.blade.php`**
- Inclut la carte, et inverse les boutons pour un nouveau compte avec `@class([...])`, qui ajoute une classe seulement si la condition est vraie.

**`routes/web.php`** : `POST /tableau-de-bord/conseil-mutuelle`, réservé aux personnes connectées.

## Tests

`tests/Feature/DashboardFirstStepsTest.php` (7 tests) : chaque situation, l'ordre des étapes, la Mutuelle déjà choisie dans le formulaire du groupe, la fermeture définitive du bandeau, le trésorier qui ne le voit pas, la connexion obligatoire. **260 tests au vert.**

## Après la fusion

`git pull` puis `php artisan migrate`.
