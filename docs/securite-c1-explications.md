# Sécurité, faille C-1 : se connecter au compte d'un autre

Branche : `fix/securite-c1`.

## La faille, en une phrase

Sur la page « Inscription », on pouvait taper **le numéro de quelqu'un d'autre** avec **sa propre adresse e-mail**. Le code arrivait dans sa boîte. Une fois le code tapé, Alodo trouvait le compte de ce numéro et **connectait le pirate dans ce compte**.

## Pourquoi ça marchait

Deux choses se combinaient.

1. **L'inscription acceptait un numéro déjà inscrit.** C'était voulu au départ, pour ne pas bloquer quelqu'un qui s'inscrit deux fois. Avec WhatsApp, ce n'était pas dangereux : le code part sur le vrai téléphone. Mais avec l'e-mail, le code part à **l'adresse tapée dans le formulaire**, et n'importe qui peut taper n'importe quelle adresse.
2. **Après le code, Alodo cherchait le compte par le numéro.** Il se disait : « le code est bon, donc c'est bien la personne de ce numéro ». C'est vrai pour un code reçu sur le numéro, mais faux pour un code reçu par e-mail.

En production, `LOGIN_CHANNELS=email` : l'e-mail est le seul canal. La faille touchait donc tous les comptes.

## Ce qui a changé, fichier par fichier

### `app/Http/Controllers/Auth/RegisterController.php`
- Si le numéro a déjà un compte, on **n'envoie aucun code**. La personne est renvoyée vers « Recevoir un code », avec son numéro déjà rempli et le message « Ce numéro a déjà un compte. Recevez un code pour vous connecter. »
- Cette page-là écrit **seulement au numéro ou à l'e-mail enregistrés dans le compte**, jamais à une adresse tapée par le visiteur.
- La session garde aussi `'register' => true` : ce code sert à **créer** un compte, rien d'autre.

### `app/Http/Controllers/Auth/VerifyCodeController.php`
Deux protections.

- **Ceinture et bretelles.** Si un code d'inscription est tapé alors qu'un compte existe pour ce numéro, on ne connecte pas. Le compte a pu être créé entre-temps, ou quelqu'un a fabriqué sa session. La personne est renvoyée vers « Recevoir un code ».
  - **Pourquoi deux protections ?** La première bloque le chemin normal. La seconde bloque les chemins qu'on n'a pas imaginés. En sécurité, on protège toujours au plus près de l'action dangereuse, ici « connecter quelqu'un ».
- **Le numéro n'est « vérifié » que par WhatsApp.** `phone_verified_at` n'est rempli que si le code est arrivé **sur le numéro**. Un code reçu par e-mail prouve qu'on possède l'adresse e-mail, pas le numéro.

### `app/Http/Controllers/MemberController.php`
- **Le cas restant.** Quelqu'un s'inscrit avec un numéro qui n'a pas encore de compte. Plus tard, le trésorier ajoute la vraie personne avec ce numéro. Alodo réutilise le compte existant : c'est la règle « un compte par numéro ».
- Désormais, si ce compte porte un autre nom que celui tapé par le trésorier, celui-ci voit : « Ce numéro avait déjà un compte Alodo au nom de « … ». Vérifiez avec la personne que c'est bien elle. »
- Le trésorier repère donc tout de suite une incohérence. Il peut alors désactiver le membre.

### Les tests

**`tests/Feature/Auth/AccountTakeoverTest.php` (nouveau)** contient 5 tests. Quatre échouaient avant la correction ; le test WhatsApp passait déjà.
1. Inscription avec le numéro d'un compte existant et une autre adresse e-mail : aucun e-mail envoyé, et personne n'est connecté.
2. Même avec une session fabriquée, un code d'inscription ne connecte pas à un compte existant.
3. Une inscription par e-mail ne marque pas le numéro comme vérifié.
4. Une inscription par WhatsApp, elle, le vérifie.
5. Le trésorier est prévenu quand le numéro a déjà un compte à un autre nom.

**`tests/Feature/Auth/AuthenticationTest.php`** : l'ancien test « s'inscrire avec un numéro déjà inscrit connecte » décrivait justement le comportement dangereux. Il vérifie maintenant qu'on est renvoyé vers « Recevoir un code », puis qu'on se connecte par ce chemin.

## Vérifications

- `php artisan test` : 312 réussis.
- `./vendor/bin/pint --test` : OK.

## Après la fusion

- **Pas de migration.**
- **Les comptes déjà créés par e-mail** gardent `phone_verified_at` rempli. Ce champ ne donne aucun droit dans Alodo aujourd'hui. Seule la nouvelle règle compte pour la suite.
