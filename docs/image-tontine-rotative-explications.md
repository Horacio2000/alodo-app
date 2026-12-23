# Illustrations de la page Tontine rotative : explications

Branche `feat/image-tontine-rotative`.

## Ce qui a changé

- **Haut de page :** l'emplacement « Photo à réaliser » est remplacé par une illustration. Au marché, une vendeuse reçoit son tour de tontine des mains de sa voisine, et son téléphone montre le versement validé.
- **« Le cas type » :** la silhouette grise est remplacée par un portrait dessiné d'Afi. Un dimanche soir, elle coche les cotisations sur son téléphone, avec son cahier et sa calculatrice posés de côté.

## Comment les images ont été faites

- Elles ont été générées avec l'outil d'images de Figma, dans le fichier Fondations, en reprenant le style de l'image « Les avantages » de l'accueil :
  - dessin plat, contours noirs ;
  - fond sable ;
  - couleurs de la charte (rouge brique, charbon, vert).
- *Pourquoi un dessin plutôt qu'une photo ?* Afi est un personnage inventé. Avec un dessin, personne ne peut croire que c'est une vraie cliente : la mention « Personnage d'illustration » reste juste.
- Le PNG d'origine fait environ 1 Mo. Il est converti en **WebP** avec PHP (GD), en deux tailles chacune :

| Image | Tailles | Poids |
|---|---|---|
| `rotative-marche` | 480 et 960 px | 46 et 122 Ko |
| `rotative-afi` | 220 et 440 px | 6 et 16 Ko |

## Les attributs de `<img>`, un par un

- **`srcset` et `sizes`** : le navigateur choisit la bonne taille. Un téléphone en 3G télécharge la petite version.
- **`width` et `height`** : la place de l'image est réservée avant son arrivée, donc la page ne « saute » pas pendant le chargement.
- **`fetchpriority="high"` sur l'image du haut** : elle est visible dès l'ouverture de la page, donc on la demande en premier. C'est elle qui compte pour la vitesse perçue (« LCP » chez Google).
- **`loading="lazy"` sur l'image d'Afi** : elle est plus bas dans la page, donc elle n'est chargée que quand on s'en approche.
- **`alt`** : il décrit ce que montre l'image, pour les lecteurs d'écran et pour Google.

## Tests

- `SiteVitrineTest::test_la_page_tontine_rotative_a_ses_illustrations` vérifie :
  - que « Photo à réaliser » a disparu ;
  - que les deux images et leur `alt` sont présents ;
  - que l'image du haut est chargée en priorité ;
  - que chaque fichier fait moins de 200 Ko.
- **Résultats :**
  - 339 tests passent ;
  - axe ne trouve aucune erreur d'accessibilité, sur téléphone comme sur ordinateur ;
  - la console du navigateur ne montre aucune erreur.

Le composant `x-site.image-a-realiser` n'est plus utilisé nulle part. Je l'ai gardé pour une prochaine photo à prévoir.
