<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Un SMS envoyé (lot 11). Sert à compter le quota du mois et à faire respecter les plafonds. */
#[Fillable(['group_id', 'sent_by', 'phone', 'purpose', 'source'])]
class SmsMessage extends Model
{
    // Pas de colonne updated_at : un SMS envoyé ne change plus.
    public const UPDATED_AT = null;

    public const PURPOSE_LOGIN = 'connexion';

    public const PURPOSE_REMINDER = 'rappel';

    // D'où vient le SMS.
    public const SOURCE_INCLUDED = 'inclus';   // quota mensuel de l'abonnement

    public const SOURCE_PACK = 'pack';         // crédits achetés par le groupe

    public const SOURCE_PLATFORM = 'plateforme'; // payé par Alodo (code de connexion de secours)
}
