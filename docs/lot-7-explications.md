# Lot 7 expliqué : finitions avant le pilote

Les spécifications prévoyaient six lots, et ils sont tous livrés. Avant le pilote avec 5 vrais groupes, il restait quelques règles du cahier des charges qui n'étaient pas encore codées. Le lot 7 les termine et ajoute les tests automatiques sur GitHub :

| Exigence | Ce que c'est |
|---|---|
| **F-08**, RM-07 | Échanger deux tours, avec l'accord du président, et garder l'historique |
| **RM-09** | Si le bénéficiaire du tour est en retard : retenue sur sa cagnotte, ou versement intégral (au choix du groupe) |
| **RM-14** | Contribution fixe de chaque membre à la caisse sociale, à chaque période |
| Specs, section 9 | Les tests se lancent tout seuls sur GitHub à chaque PR (GitHub Actions) |

Lis ce document avec le code ouvert à côté dans VS Code.

## 1. Échanger deux tours (F-08)

### 1.1 La règle

RM-07 dit : l'ordre des tours est fixé avant le premier tour, mais « deux membres peuvent échanger leurs tours avec l'accord du président ; l'échange est journalisé ».

J'ai choisi d'échanger seulement **qui** reçoit. La position (tour 4) et la date (5 janvier) ne bougent pas. Pourquoi ? Parce que la commission et les suppléments payés par les membres sont rattachés à la **position** du tour (lot 4). En échangeant uniquement les bénéficiaires, tous ces calculs restent justes sans rien toucher d'autre.

### 1.2 Le code : `app/Services/Turns/TurnScheduler.php`, méthode `swap()`

Dans une transaction :
1. on lit les deux tours avec `lockForUpdate()`, pour que deux échanges lancés en même temps ne se mélangent pas ;
2. on refuse si un des tours est **déjà versé** (l'argent est parti, on ne réécrit pas l'histoire) ;
3. on refuse si les deux tours sont au **même membre** (un membre à 2 mains) : il n'y a rien à échanger ;
4. on échange les `membership_id` ;
5. on écrit dans le journal (`turns.swapped`) : quels tours, quels membres, le motif.

C'est une `DomainException` qui porte le message d'erreur. Le contrôleur l'attrape et l'affiche sous le formulaire : c'est le même style que pour le tirage des tours.

### 1.3 Le contrôleur et l'écran

- `app/Http/Controllers/TurnController.php` : nouvelle méthode `swap()`. Elle vérifie que c'est le président (`manageTurns`), que les deux tours sont différents (règle `different:first_turn_id`) et que le **motif** est rempli. Elle passe aussi l'historique des échanges à la vue : ce sont les lignes du journal `turns.swapped`. On ne crée pas de nouvelle table : le journal des actions sert déjà à ça.
- `resources/views/turns/edit.blade.php` : un formulaire « Échanger deux tours » (deux listes de tours pas encore versés, un motif), puis « Historique des échanges ».
- Route : `POST /groupes/{id}/tours/echange` (nom `turns.swap`) dans `routes/web.php`.
- `app/Support/AuditLabel.php` : le libellé « Tours échangés » et les détails « Tours » et « Membres » pour la page Journal.

## 2. Retenue sur la cagnotte d'un bénéficiaire en retard (RM-09)

### 2.1 Le problème

C'est le tour de Rose : elle reçoit 20 000 FCFA. Mais elle n'a pas payé sa cotisation du mois (5 000 FCFA). Deux habitudes existent dans les tontines :
- **versement intégral** : elle reçoit 20 000, et elle doit toujours ses 5 000 ;
- **retenue** : on lui remet 15 000, et ses 5 000 sont considérés comme payés.

Le cahier des charges laisse le choix au groupe. Nouvelle case dans les règles du groupe : « Retenir son retard sur la cagnotte » (clé `withhold_arrears`). Elle est décochée par défaut, donc rien ne change pour les groupes existants.

### 2.2 Le calcul : `app/Services/Turns/PayoutService.php`

- `withholding()` calcule la retenue : ce que doit le bénéficiaire (cotisations en retard + pénalités, c'est `Balance::owed()` du lot 5), sans jamais dépasser ce qu'il devait recevoir. Elle vaut 0 si le groupe n'a pas coché la case, ou si le membre est à jour.
- `payOut()` :
  1. le versement (`versement`) vaut maintenant **cagnotte nette − retenue** ;
  2. la retenue est enregistrée comme une **cotisation** de Rose, avec `ContributionService::record()`, la même méthode que le formulaire « Encaisser ».

Pourquoi passer par `ContributionService` au lieu d'écrire directement une ligne ? Parce que ce service connaît déjà l'ordre de paiement (retard d'abord, puis pénalités, puis avance) et le découpage du supplément de commission. Réutiliser le même code, c'est être sûr que la retenue se comporte **exactement** comme un paiement en espèces. Une seule règle, un seul endroit (c'est la même idée qu'`OfflineSnapshot::suggested()` au lot 6).

Pour cela, `record()` accepte deux paramètres facultatifs nouveaux : `note` (« Retenue sur la cagnotte du tour 2 ») et `relatedId` (l'id du versement). Grâce à `related_id`, on retrouve la retenue à partir du versement, et l'historique du membre affiche la note.

Et pour la caisse ? Rien ne se perd : la cagnotte sortie de la caisse diminue de 5 000, et la cotisation de Rose « entre » 5 000. Le total est le même qu'avant, mais maintenant il est juste membre par membre.

### 2.3 Ce que voit le trésorier

- `resources/views/payouts/create.blade.php` : une ligne « Retenue pour son retard − 5 000 FCFA » et le bon montant « À remettre ». Une phrase explique que la retenue règle d'abord le retard, puis les pénalités.
- `app/Services/Receipts/ReceiptText.php` : le reçu WhatsApp du versement affiche la ligne « Retenue pour retard ».
- Le journal (`turn.paid_out`) garde le montant de la retenue (`retenue_fcfa`).

## 3. La contribution à la caisse sociale (RM-14)

### 3.1 La règle

RM-14 : « La caisse sociale reçoit une contribution fixe de [montant] par membre et par [période] ». Au lot 5, le trésorier pouvait déjà enregistrer une entrée à la main, mais Alodo ne savait pas **qui avait payé ce mois-ci**.

Nouveau champ dans les règles : « Contribution de chaque membre par période (FCFA) » (clé `social_fund_fcfa`). La période est celle du groupe : un mois pour une tontine mensuelle, une semaine pour une hebdomadaire.

### 3.2 Le code : `app/Services/Ledger/SocialFundService.php`

- `currentPeriod()` : la période en cours, de la dernière échéance arrivée (comprise) à la suivante (non comprise). Exemple : groupe mensuel qui démarre le 5, on est le 10 mars, donc du 5 mars au 4 avril. On réutilise `PeriodSchedule` du lot 2, qui sait déjà calculer les échéances.
- `contributionStatus()` : pour chaque membre actif, combien il a versé à la caisse **dans la période** (une seule requête SQL avec `SUM` et `GROUP BY`), et s'il est à jour.
- `collectContributions()` : encaisse d'un coup pour les membres cochés. Il crée **une entrée par membre** (avec la méthode `deposit()` qui existait déjà), pour que chacun ait sa ligne dans le journal et dans l'historique. Les membres déjà à jour sont ignorés : recocher quelqu'un ne le fait pas payer deux fois.

Pas de nouvelle table, pas de « dette » stockée : comme toujours, on **calcule** à partir du journal.

### 3.3 L'écran

`resources/views/social-fund/show.blade.php` : un bloc « Contributions de la période » avec la liste des membres, une pastille « Payé » ou « À payer », une case à cocher pour ceux qui n'ont pas payé, et le bouton « Encaisser pour les membres cochés ». Route : `POST /groupes/{id}/caisse-sociale/contributions` (nom `social-fund.contributions`), dans `SocialFundController::contributions()`.

Une simplification à connaître : une entrée compte pour la période où elle est **datée**. Si un membre paie en mars la contribution de février, elle compte pour mars. Pour un pilote, c'est suffisant. On pourra rattacher chaque contribution à une période précise plus tard si les trésoriers le demandent.

## 4. Les tests automatiques sur GitHub : `.github/workflows/tests.yml`

Jusqu'ici, c'est toi (ou moi) qui lançais `php artisan test` avant de fusionner. Les spécifications (section 9) demandent que **chaque fusion déclenche les tests**. C'est le rôle de **GitHub Actions**.

Le fichier décrit ce que GitHub fait à chaque `push` sur `main` et à chaque pull request :
1. il démarre une machine Linux neuve ;
2. il installe PHP 8.3 (`shivammathur/setup-php`) et les dépendances (`composer install`) ;
3. il vérifie le style du code avec Pint (`--test` = vérifier sans modifier) ;
4. il installe Node, puis construit le CSS et le JS (`npm ci`, puis `npm run build`), pour détecter une erreur de compilation ;
5. il copie `.env.example` en `.env`, génère une clé, et lance `php artisan test`. Les tests utilisent SQLite en mémoire (réglé dans `phpunit.xml`) : pas besoin de PostgreSQL sur la machine de GitHub.

Sur la page de ta PR, tu verras une **coche verte** (tout passe) ou une **croix rouge** (clique dessus pour voir l'erreur). Règle simple : on ne fusionne pas une croix rouge.

Bonus : comme `.env.example` est utilisé tel quel, c'est une raison de plus pour qu'il ne contienne **jamais** de secret.

Le **déploiement** automatique sur le VPS (l'étape après les tests) n'est pas fait : il faut d'abord le serveur.

## 5. Petits changements

- `resources/views/members/_history.blade.php` : la note d'une cotisation s'affiche maintenant (avant, seulement pour les autres types). C'est ce qui montre « Retenue sur la cagnotte du tour 2 ».
- `database/seeders/DatabaseSeeder.php` : la « Tontine du lundi » de démo a une contribution de 500 FCFA par mois et la retenue activée.
- `app/Http/Controllers/GroupRulesController.php` et `resources/views/groups/rules.blade.php` : les deux nouveaux réglages. La case « retenue » n'apparaît que pour une tontine rotative, car une tontine d'épargne n'a pas de tours.

## 6. Les tests (184 au total, 10 nouveaux)

`tests/Feature/TurnSwapTest.php` :
- le président échange deux tours, les dates ne bougent pas, l'échange est journalisé et affiché ;
- un tour déjà versé ne s'échange plus ;
- seul le président peut échanger ;
- le motif est obligatoire, les deux tours doivent être différents ;
- deux tours du même membre ne s'échangent pas.

`tests/Feature/ArrearsAndContributionsTest.php` :
- sans retenue, le bénéficiaire en retard reçoit tout et reste en retard ;
- avec retenue, il reçoit 15 000 au lieu de 20 000, ses 5 000 sont enregistrés et liés au versement, il n'est plus en retard, et le reçu affiche la retenue ;
- la retenue ne touche pas un bénéficiaire à jour ;
- contributions de la période : affichage, encaissement groupé, pas de double paiement, remise à zéro à la période suivante ;
- seul un responsable encaisse les contributions.

## 7. Pour essayer chez toi

```
git pull
php artisan migrate      # rien de nouveau dans la base, mais garde le réflexe
php artisan test
```

1. Connecte-toi avec Afi (0197000001), ouvre « Tontine du lundi » puis **Tours** : échange deux tours avec un motif et regarde l'historique.
2. Ouvre **Règles** : tu vois la contribution à la caisse sociale et la case de retenue.
3. Ouvre **Caisse sociale** : coche deux membres et encaisse leur contribution.
4. Pour voir une retenue, il faut que le prochain bénéficiaire soit en retard. Les tests automatiques montrent ce cas pas à pas (`test_avec_retenue_le_retard_est_regle_sur_la_cagnotte`).

## 8. Ce qui reste avant le pilote

- **Déployer sur le VPS** (lot 1 des specs) : il faut louer le serveur et le nom de domaine. Ensuite on ajoutera HTTPS, la compression gzip et le déploiement automatique après les tests.
- **Supervision** (NF-08) : une sonde externe sur `/up`, qui existe déjà, et Sentry pour les erreurs.
- **Sauvegardes** (NF-09) : une sauvegarde quotidienne de PostgreSQL, gardée 30 jours.
- **Toujours à trancher** : le prix de l'abonnement (2 000 FCFA provisoire) et ce qui se passe à l'expiration.
- **Vrai agrégateur Mobile Money** quand tu as le compte marchand, et tests sur de vrais téléphones en 3G.
