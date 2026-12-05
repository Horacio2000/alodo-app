<?php

/*
 * Messages d'erreur des formulaires en français (NF-14 : textes externalisés).
 * Seules les règles utilisées par Alodo sont traduites ; on complétera au besoin.
 */
return [
    'array' => 'Le champ :attribute doit être une liste.',
    'before_or_equal' => 'Le champ :attribute doit être une date antérieure ou égale à :date.',
    'in' => 'La valeur choisie pour :attribute n\x27est pas valide.',
    'required_if' => 'Le champ :attribute est obligatoire.',
    'uuid' => 'Le champ :attribute n\x27est pas valide.',
    'after_or_equal' => 'Le champ :attribute doit être une date postérieure ou égale au :date.',
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'date' => 'Le champ :attribute n\'est pas une date valide.',
    'digits' => 'Le champ :attribute doit contenir :digits chiffres.',
    'enum' => 'La valeur choisie pour :attribute n\'est pas valide.',
    'exists' => 'La valeur choisie pour :attribute n\'est pas valide.',
    'file' => 'Le champ :attribute doit être un fichier.',
    'image' => 'Le champ :attribute doit être une image.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'max' => [
        'file' => 'Le fichier :attribute ne doit pas dépasser :max Ko.',
        'numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'mimes' => 'Le fichier :attribute doit être de type : :values.',
    'min' => [
        'numeric' => 'Le champ :attribute doit être au moins :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être un texte.',

    'attributes' => [
        'name' => 'nom',
        'phone' => 'numéro de téléphone',
        'code' => 'code',
        'photo' => 'photo',
        'description' => 'description',
        'type' => 'modèle',
        'starts_on' => 'date de début',
    ],
];
