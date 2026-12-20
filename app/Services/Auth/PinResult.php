<?php

namespace App\Services\Auth;

/** Le résultat d'une connexion par code PIN (lot 12). */
enum PinResult
{
    case Valid;
    case Invalid;
    case Locked;
    case NotSet;
}
