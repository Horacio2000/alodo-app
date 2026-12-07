# Lot 5 expliqué : pénalités, rappels, caisse sociale, journal

Ce document explique ce que fait le lot 5, pourquoi il est construit comme ça, et où se trouve chaque morceau.
Lis-le avec le code ouvert à côté dans VS Code.

## 1. L'idée de départ : tout est une ligne du journal

Depuis le lot 2, Alodo suit une règle simple (RM-04, NF-13) : **chaque mouvement d'argent est une ligne de la table `operations`, et on n'en modifie ni n'en supprime jamais aucune**. Il n'y a aucune colonne « solde » dans la base de données : un solde se **calcule** toujours en additionnant les lignes.

Le lot 5 ne change pas cette règle. Il ajoute juste de nouveaux **types** de lignes dans `app/Enums/OperationType.php` :

| Type | Ce que c'est | Sens de l'argent |
|---|---|---|
| `penalite` | une pénalité de retard | une **dette** du membre (pas encore de l'argent reçu) |
| `paiement_penalite` | la part d'un paiement qui règle des pénalités | argent reçu |
| `caisse_entree` | argent qui entre dans la caisse sociale | argent reçu |
| `caisse_sortie` | aide versée à un membre par la caisse sociale | argent sorti |

Pour corriger une erreur, on fait comme pour les cotisations : on ajoute une ligne `annulation` qui pointe vers la ligne fautive (`reverses_id`). La création de cette ligne est maintenant dans une petite classe partagée, `app/Services/Ledger/Reversal.php`, parce que trois services en ont besoin (cotisations, pénalités, caisse).

**Pourquoi c'est bien :** l'historique ne ment jamais. Si le trésorier annule une pénalité, tout le monde voit la pénalité barrée ET le motif de l'annulation.

## 2. Les pénalités (F-12, RM-10 à RM-13)

### 2.1 Le solde connaît maintenant les pénalités

- `app/Services/Ledger/MemberLedger.php` a une nouvelle méthode `penaltyDue()` : pénalités non annulées **moins** paiements de pénalité non annulés. Encore un calcul, rien n'est stocké.
- `app/Services/Ledger/Balance.php` reçoit un champ `penalties` et trois méthodes :
  - `owed()` : tout ce que doit le membre (retard de cotisation + pénalités) ;
  - `hasDebt()` : vrai s'il doit quelque chose ;
  - `summary()` : affiche par exemple « En retard de 15 000 FCFA, pénalités dues 1 000 FCFA ».
- `isLate()` ne parle toujours **que des cotisations**. C'est voulu : les statistiques du lot 3 (ponctualité, RM-34) comptent les cotisations en retard, pas les pénalités. On n'a donc rien cassé là-bas.

`Balance` est une classe `readonly` : une fois créée, elle ne change plus. Pour lui ajouter les pénalités, `withPenalties()` renvoie une **nouvelle** `Balance`. C'est un style courant pour les objets qui représentent une valeur.

### 2.2 Le calcul de nuit

Fichier principal : `app/Services/Ledger/PenaltyService.php`, méthode `applyAutomatic()`.

Pour chaque groupe qui a une pénalité dans ses règles, et pour chaque membre actif :

1. On prend les échéances dont le délai de grâce est **entièrement** passé. Avec une échéance le 5 et 3 jours de grâce, le dernier jour de grâce est le 8 : la pénalité peut tomber à partir du 9.
2. Pour chaque échéance, on regarde ce que le membre avait payé **à la fin du délai de grâce** (`paid(until: ...)`). Si c'était moins que le total dû jusqu'à cette échéance, il était en retard : on crée une pénalité.
3. **RM-11 :** une seule pénalité par échéance. Avant d'en créer une, on vérifie qu'il n'en existe pas déjà une pour cette échéance (`period_due_on`), **même annulée**. Sans ça, si le trésorier annule une pénalité, le calcul de la nuit suivante la recréerait et annulerait sa décision.

Le montant (RM-10) vient de `amountFor()` : soit un montant fixe (`penalty_fcfa`), soit un pourcentage de ce que doit le membre à chaque échéance (`penalty_percent`, donc selon ses mains). Le pourcentage est arrondi au franc près.

La pénalité est inscrite au nom du président (la colonne `created_by` est obligatoire). Dans le journal des actions, l'auteur est vide, et l'écran affiche « Alodo (automatique) ».

### 2.3 La commande et le planificateur

Dans `routes/console.php` :

- `php artisan alodo:penalites` lance le calcul à la main. `--date=2027-01-15` le lance pour une autre date, pratique pour tester.
- `Schedule::command('alodo:penalites')->dailyAt('01:00')` dit à Laravel de la lancer chaque nuit à 1 h. En production, il suffira d'une seule tâche cron qui appelle `php artisan schedule:run` chaque minute ; Laravel décide lui-même quoi lancer. `withoutOverlapping()` empêche deux calculs de tourner en même temps.

En local, rien ne tourne tout seul. Lance `php artisan alodo:penalites`, ou `php artisan schedule:work` qui joue le rôle du cron.

### 2.4 Comment un paiement règle les pénalités

Dans `app/Services/Ledger/ContributionService.php`, méthode `record()`, l'argent reçu sert **dans cet ordre** :

1. les cotisations en retard ;
2. puis les pénalités ;
3. puis les échéances à venir (l'avance).

```php
$penaltyPart = min($balance->penalties, max(0, $amount - $balance->late()));
```

En français : « la part pénalité, c'est ce qui reste après avoir couvert le retard, sans dépasser les pénalités dues ».

**Pourquoi cet ordre :** si les pénalités passaient en premier, un membre qui paie juste sa cotisation resterait en retard de cotisation, et il prendrait une **nouvelle** pénalité le mois suivant. C'est un effet boule de neige injuste. Le cahier des charges ne fixe pas l'ordre ; c'est un choix que tu peux changer si les groupes préfèrent l'inverse.

La part pénalité devient une ligne `paiement_penalite` liée à la cotisation par `related_id`, exactement comme le supplément de commission du lot 3. Conséquence pratique : **annuler la cotisation annule aussi le paiement de pénalité**, sans code en plus, car `cancel()` annule déjà toutes les lignes liées.

Le reçu (`app/Services/Receipts/ReceiptText.php`) affiche le total payé et la ligne « Dont pénalités de retard : … ». Le montant proposé dans le formulaire d'encaissement inclut maintenant les pénalités (`ContributionController::suggestedAmount`).

### 2.5 Ajout et annulation à la main (RM-12)

- **Ajout** : sur la fiche d'un membre, le bloc « Ajouter une pénalité » (montant + motif obligatoire), par exemple pour une absence à la réunion. Route : `POST /groupes/{g}/membres/{m}/penalites` → `PenaltyController::store`.
- **Annulation** : le lien « Annuler » à côté d'une pénalité dans l'historique, avec un motif obligatoire. Route : `POST /groupes/{g}/penalites/{op}/annulation` → `PenaltyController::cancel`.
- **Garde-fou :** une pénalité **déjà payée** ne s'annule pas directement, car il faudrait rendre de l'argent. Le message explique d'annuler d'abord la cotisation qui l'a réglée.

Seuls le trésorier et le président peuvent faire ces actions (politique `recordOperations`, déjà utilisée pour les cotisations).

## 3. Les règles du groupe (nouvel écran)

Jusqu'ici, les règles (`groups.rules`, une colonne JSON) étaient copiées du modèle de tontine à la création, puis ne bougeaient plus. Le président peut maintenant les modifier sur `/groupes/{g}/regles` :

- la pénalité : aucune, un montant fixe ou un pourcentage ;
- le délai de grâce ;
- activer la caisse sociale ;
- RM-13 : envoyer les pénalités payées dans la caisse sociale, ou les laisser dans la caisse générale.

Fichiers : `app/Http/Controllers/GroupRulesController.php` et `resources/views/groups/rules.blade.php`. Quelques points à remarquer :

- `exclude_unless:penalty_kind,fixed` dans la validation : le champ « montant » n'est vérifié **que si** on a choisi « montant fixe ».
- `array_merge($old, [...])` garde les autres règles (la commission, par exemple) intactes.
- Chaque changement écrit une ligne `rules.updated` dans le journal, avec les valeurs avant et après.
- Les cases à cocher ont un `<input type="hidden" value="0">` juste avant elles. Une case décochée n'est pas envoyée par le navigateur ; le champ caché garantit qu'on reçoit bien « 0 ».

Nouvelle politique dans `app/Policies/GroupPolicy.php` : `updateRules` (président seulement).

## 4. Les rappels WhatsApp (F-18, US-04)

Page `/groupes/{g}/rappels`, fichier `app/Http/Controllers/ReminderController.php`.

1. On calcule le solde de chaque membre actif.
2. On garde ceux qui doivent quelque chose (`hasDebt()`), du plus gros montant au plus petit.
3. Pour chacun, on écrit le message (`message()`) et on fabrique le lien `wa.me` avec `WhatsApp::link()`, le même outil que pour les reçus.

Le trésorier appuie sur « Envoyer le rappel sur WhatsApp » : WhatsApp s'ouvre sur son téléphone avec le texte déjà écrit. Ça ne coûte rien et ne demande aucune API. Le bouton « Rappels » du tableau du groupe affiche le nombre de membres concernés dans une pastille rouge.

## 5. La caisse sociale (F-14, RM-14 à RM-16)

Fichier principal : `app/Services/Ledger/SocialFundService.php`.

- **Solde** = entrées − sorties, plus les paiements de pénalité si le groupe l'a choisi (RM-13), sans les opérations annulées. C'est toujours un calcul.
- **Entrée** (`deposit`) : un membre (facultatif, pour un don extérieur), un montant et un motif.
- **Sortie** (`withdraw`), RM-15 : un **motif** obligatoire (décès, mariage, naissance, maladie, autre) et un **bénéficiaire** obligatoire. La précision va dans la note, par exemple « Naissance : Naissance de sa fille ».
- **RM-16** : si la sortie dépasse le solde, elle est refusée avec le message « Solde insuffisant : la caisse sociale contient 3 000 FCFA. »
- **Annulation** : possible avec un motif. Annuler une **entrée** est refusé si ça rendait la caisse négative.

**`lockForUpdate()` :** avant de vérifier le solde, on verrouille la ligne du groupe en base. Si deux trésoriers enregistrent une sortie à la même seconde, le second attend que le premier ait fini, puis voit le nouveau solde. Sans ce verrou, les deux pourraient passer et la caisse deviendrait négative.

Écran : `resources/views/social-fund/show.blade.php` (solde en carte sombre, formulaires Entrée et Sortie, liste des mouvements). Le tableau du groupe affiche le solde de la caisse quand elle est activée (F-15).

**Pas encore fait :** la contribution automatique « X FCFA par membre et par période » de RM-14. Pour l'instant, le trésorier l'enregistre comme une entrée.

## 6. Le journal des actions (F-20)

La table `audit_logs` se remplit depuis le lot 1 (`AuditLogger::record(...)`). Le lot 5 la rend **lisible** :

- page `/groupes/{g}/journal`, réservée au président (nouvelle politique `viewJournal`) ;
- `app/Support/AuditLabel.php` traduit les noms techniques (`penalty.cancelled`) en français (« Pénalité annulée »). Il affiche aussi les détails utiles : montant, motif, échéance ;
- `paginate(30)` découpe la liste en pages de 30 lignes.

Le code enregistre des noms techniques stables, et l'écran les traduit. On peut donc changer un libellé sans toucher aux données déjà enregistrées.

## 7. Le bilan

`app/Services/Reports/GroupReport.php` remplace le « 0 » provisoire du lot 4 par les vraies pénalités. Il ajoute aussi le total des pénalités payées et les entrées et sorties de la caisse sociale sur la période. Le PDF et l'écran utilisent les mêmes chiffres, comme avant.

## 8. Les données de démo

`database/seeders/DatabaseSeeder.php` crée une démo complète :

- Afi (présidente, `01 97 00 00 01`), une Mutuelle ;
- la « Tontine du lundi » avec 5 membres et une commission de 5 % ;
- les tours tirés, la première cagnotte versée ;
- des membres à jour, en retard ou qui ont payé en retard ;
- les pénalités de la nuit et la caisse sociale.

Il passe par les **mêmes services** que l'application, pas par des insertions directes en base. Les données respectent donc toutes les règles, et le journal est rempli comme en vrai.

**Attention :** `php artisan migrate:fresh --seed` **efface toute ta base locale** avant de la remplir. Je ne l'ai pas lancé sur ta base PostgreSQL. Je l'ai vérifié sur une base SQLite jetable.

## 9. Les tests (155 au total, 26 nouveaux)

| Fichier | Ce qu'il vérifie |
|---|---|
| `tests/Feature/PenaltyTest.php` | une pénalité par échéance et jamais deux ; pas de pénalité pendant la grâce ; un paiement dans la grâce l'évite ; le pourcentage selon les mains ; l'ordre retard → pénalités → avance ; le reçu ; l'annulation (avec motif, sans retour la nuit suivante) ; le refus d'annuler une pénalité payée ; les droits ; la commande ; le bilan |
| `tests/Feature/SocialFundTest.php` | caisse fermée tant que le président ne l'active pas ; entrée et sortie ; motif et bénéficiaire obligatoires ; solde jamais négatif ; annulations ; RM-13 |
| `tests/Feature/RemindersJournalTest.php` | le lien WhatsApp exact du rappel ; les droits ; le journal en français |
| `tests/Feature/DemoSeederTest.php` | `migrate:fresh --seed` fonctionne et la démo est complète |

Une astuce utilisée partout : `$this->travelTo('2026-03-10')` fige la date du jour pendant le test. Sans ça, un test sur les retards donnerait un résultat différent selon le jour où on le lance.

## 10. Pour essayer chez toi

```powershell
git fetch origin
git checkout feat/penalites-caisse-rappels
php artisan alodo:penalites
composer dev
```

Ensuite, ouvre le tableau de ton groupe : boutons « Rappels », lien « Modifier » dans les règles (pour activer la caisse sociale), lien « Journal ».

## 11. Ce qui reste du lot 4 et du lot 5

- F-08 : l'échange de tours entre deux membres, et RM-09.
- RM-14 : la contribution automatique à la caisse sociale.
- Le cahier dit que les pénalités doivent suivre la version des règles en vigueur à chaque échéance (`rule_changes`). Pour l'instant, elles utilisent les règles actuelles.
