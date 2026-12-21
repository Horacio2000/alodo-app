# E-mails aux couleurs d'Alodo : explications

Avant, les e-mails étaient du texte presque brut. Maintenant, ils ont tous la même présentation : une bande rouge Alodo en haut, le logo, un corps clair, puis un pied de page.

## Fichiers, un par un

### `resources/views/components/mail/layout.blade.php` (nouveau)
C'est le **modèle commun** de tous les e-mails, sur le même principe que `<x-layout>` pour les pages du site. Chaque e-mail écrit seulement son contenu, et le modèle ajoute :
- **l'en-tête** : une bande rouge de 6 pixels, puis le logo ;
- **le corps** : une carte blanche aux coins arrondis ;
- **le pied de page** : la raison de l'e-mail, la phrase « Alodo ne détient jamais l'argent des membres », le lien du site et « © année Alodo. Tous droits réservés. ».

Pourquoi des `<table>` et des `style="..."` partout ? Les messageries comme Gmail ou Outlook ignorent Tailwind, les feuilles de style et la plupart du CSS moderne. Les tableaux avec des styles écrits sur chaque balise sont la seule méthode qui s'affiche correctement partout. C'est vieux, mais c'est la règle pour les e-mails.

Le **texte d'aperçu** (`preheader`) est la ligne grise qu'on voit sous l'objet dans la boîte de réception. Il est caché dans l'e-mail lui-même.

### `public/images/email/logo.png` (nouveau)
Le logo en PNG. Gmail et Outlook n'affichent pas les images SVG, donc j'ai converti le SVG du site en PNG, en double taille pour qu'il reste net sur les écrans de téléphone.

Le logo est **joint à l'e-mail** (`$message->embed(...)`) au lieu d'être un lien vers notre serveur. Il s'affiche donc même en local, et sans que la messagerie demande « afficher les images ? ».

### `resources/views/mail/login-code.blade.php` (modifié)
L'e-mail du code de connexion utilise le modèle. Il contient :
- le code en grand dans un encadré gris ;
- le bouton rouge « Me connecter à Alodo ». C'est un lien dans une case de tableau colorée, car c'est la forme de bouton qui marche partout ;
- un encadré rose « Ne partagez jamais ce code » contre les arnaques.

### `resources/views/mail/login-code-text.blade.php` (modifié)
C'est la **version texte**, pour les messageries qui n'affichent pas le HTML. Les filtres anti-spam aiment aussi qu'un e-mail ait les deux versions.

### `app/Mail/TestEmail.php`, `resources/views/mail/test*.blade.php` (nouveaux)
L'e-mail de `php artisan alodo:test-email` utilise maintenant le même modèle. Le test montre donc à quoi ressembleront les vrais e-mails.

### `routes/console.php` (modifié)
La commande envoie `TestEmail` au lieu d'un texte brut.

### `tests/Feature/EmailDesignTest.php` (nouveau, 4 tests)
Ils vérifient que l'e-mail contient le code, le bouton (seulement s'il y a un lien), l'avertissement, le copyright et la couleur Alodo. Ils vérifient aussi qu'à l'envoi, le logo est bien joint (`cid:`) et non chargé depuis Internet.

## Pour un prochain e-mail
```blade
<x-mail.layout :message="$message ?? null" preheader="Résumé affiché dans la boîte" raison="Pourquoi la personne reçoit cet e-mail.">
    <h1 style="...">Titre</h1>
    <p>Contenu…</p>
</x-mail.layout>
```
