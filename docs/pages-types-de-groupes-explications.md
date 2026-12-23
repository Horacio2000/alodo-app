# Pages « Tontine d'épargne » et « Association et caisse sociale » : explications

Branche `feat/seo-etape-3`.

## Pourquoi ces pages ?

Sur l'accueil, deux cartes ne menaient pas à la bonne page :
- « Tontine d'épargne » menait à la FAQ, qui ne parle pas d'épargne ;
- « Association » menait à Tarifs, qui ne parle plus d'association.

L'audit SEO avait aussi relevé un manque : aucune page ne répondait aux recherches « caisse sociale » ou « association d'entraide ».

## La règle suivie pour écrire

Chaque phrase décrit ce que l'application fait **vraiment**. J'ai vérifié chaque point dans le code avant de l'écrire.

| Ce que dit la page | Où c'est dans le code |
|---|---|
| Total épargné de chaque membre, retards, reçus | `MemberLedger`, reçus WhatsApp |
| Pénalité facultative, délai de grâce | `config/tontine_types.php` (épargne : 0 F, 7 jours) |
| Chacun voit son compte, les autres seulement si le groupe le décide | règle `balances_visible_to_members` |
| Plusieurs mains | `memberships.shares` |
| Président et trésorier gèrent, membres consultent | `GroupPolicy::recordOperations` |
| Motifs de sortie : décès, mariage, naissance, maladie, autre | `SocialFundService::REASONS`. La page lit cette liste directement : si elle change, la page suit |
| Contribution fixe à la caisse, pénalités versées à la caisse | `GroupRulesController` (`social_fund_fcfa`, `penalties_to_social_fund`) |
| Chaque membre voit la caisse | `SocialFundController::show` : `Gate::authorize('view')` |
| Annulation visible plutôt qu'effacement | opération `Annulation` |
| Bilan PDF avec la caisse | `GroupReport` (`social_fund`) |
| Mutuelle qui réunit plusieurs groupes | F-26 |

**Ce que la page ne dit pas, parce que l'application ne le fait pas :**
- Alodo n'enregistre pas la **remise de l'épargne** à la fin. La page dit : « vous lui remettez l'argent comme d'habitude » ;
- Alodo ne **sort pas l'argent** de la caisse : il note la sortie décidée par le bureau.

## Fichiers

- **`app/Support/Site.php`** : deux nouvelles entrées dans `PAGES`.
  - `tontine-epargne`, à l'adresse `/tontine-epargne` ;
  - `association`, à l'adresse `/association-caisse-sociale` : on met le mot-clé dans l'adresse.
  - Les routes fr et fon, le sitemap, le title, la description et le `noindex` du fon viennent tout seuls : tout est construit à partir de `PAGES`.
- **`resources/views/site/tontine-epargne.blade.php`** et **`association.blade.php`** : même modèle que la page Tontine rotative.
  - Elles reprennent les composants du design system : titre de section, cartes, questions, appel final.
  - Pas de « Photo à réaliser » : le motif Figma du type de groupe sert d'illustration.
  - L'exemple « Koffi » est marqué « Personnage d'illustration ».
- **`resources/views/site/accueil.blade.php`** : les cartes pointent vers les nouvelles pages.
- **Liens internes :** chaque page de type renvoie vers les deux autres, vers la FAQ, vers Tarifs et vers Sécurité.

## Tests

- `SeoTest::test_chaque_carte_type_de_groupe_mene_a_sa_page` : lit les trois cartes de l'accueil et vérifie l'adresse de chacune.
- `SeoTest::test_les_pages_epargne_et_association_decrivent_ce_que_fait_l_application` : vérifie les contenus clés et les liens, et le `noindex` sur la version fon.
- **Les tests qui existaient déjà couvrent aussi ces pages, sans rien ajouter**, parce qu'ils parcourent `Site::PAGES` :
  - longueur du title et de la description ;
  - un seul H1 ;
  - aucune promesse ;
  - aucun texte « à remplir » ;
  - sitemap.
- **Résultats :**
  - 338 tests passent ;
  - axe ne trouve aucune erreur d'accessibilité sur les deux pages ;
  - la console du navigateur ne montre aucune erreur ;
  - captures vérifiées à 390 px et 1440 px.
