<?php

namespace App\Enums;

/**
 * Type de groupe (cahier des charges, section 8). Chaque type a un modèle
 * de règles par défaut dans config/tontine_types.php.
 */
enum GroupType: string
{
    case Rotative = 'rotative';
    case Epargne = 'epargne';
    case Association = 'association';

    public function label(): string
    {
        return config("tontine_types.{$this->value}.label");
    }

    /** Règles par défaut du modèle, copiées dans groups.rules à la création. */
    public function defaultRules(): array
    {
        return config("tontine_types.{$this->value}.rules");
    }
}
