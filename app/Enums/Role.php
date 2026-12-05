<?php

namespace App\Enums;

/**
 * Rôle d'une personne DANS UN GROUPE (RM-18). Il est porté par l'adhésion.
 *
 * Un "enum" PHP liste les seules valeurs possibles : impossible d'écrire
 * 'presidente' ou 'Tresorier' par erreur, PHP refuse.
 */
enum Role: string
{
    case President = 'president';
    case Tresorier = 'tresorier';
    case Membre = 'membre';

    public function label(): string
    {
        return match ($this) {
            self::President => 'Président',
            self::Tresorier => 'Trésorier',
            self::Membre => 'Membre',
        };
    }
}
