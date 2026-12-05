<?php

/*
|--------------------------------------------------------------------------
| Modèles de tontine (niveau 2 des règles, specs section 4.2)
|--------------------------------------------------------------------------
|
| Chaque modèle donne des valeurs par défaut. À la création d'un groupe,
| ces valeurs sont COPIÉES dans groups.rules : le président pourra ensuite
| les ajuster pour son groupe (niveau 3) sans toucher aux autres groupes.
|
| Montants en FCFA, toujours des entiers.
|
*/

return [

    'rotative' => [
        'label' => 'Tontine rotative',
        'description' => 'À chaque période, tout le monde cotise et un membre reçoit la cagnotte.',
        'rules' => [
            'penalty_fcfa' => 500,
            'grace_days' => 3,
            'social_fund_enabled' => false,
            'balances_visible_to_members' => false,
            'commission' => ['enabled' => false],
        ],
    ],

    'epargne' => [
        'label' => 'Tontine d\'épargne',
        'description' => 'Chaque membre épargne et récupère son total à une date fixée.',
        'rules' => [
            'penalty_fcfa' => 0,
            'grace_days' => 7,
            'social_fund_enabled' => false,
            'balances_visible_to_members' => false,
            'commission' => ['enabled' => false],
        ],
    ],

    'association' => [
        'label' => 'Association',
        'description' => 'Cotisations régulières et caisse sociale pour les événements.',
        'rules' => [
            'penalty_fcfa' => 0,
            'grace_days' => 7,
            'social_fund_enabled' => true,
            'balances_visible_to_members' => false,
            'commission' => ['enabled' => false],
        ],
    ],

];
