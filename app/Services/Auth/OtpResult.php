<?php

namespace App\Services\Auth;

/** Résultat de la vérification d'un code reçu (WhatsApp ou e-mail). */
enum OtpResult
{
    case Valid;
    case Invalid;          // mauvais code, il reste des essais
    case Expired;          // plus de code en cours (expiré ou déjà utilisé)
    case TooManyAttempts;  // 5 essais ratés : il faut demander un nouveau code

    public function message(): string
    {
        return match ($this) {
            self::Valid => '',
            self::Invalid => 'Ce code n\'est pas le bon. Vérifiez le message reçu et réessayez.',
            self::Expired => 'Ce code a expiré. Demandez-en un nouveau.',
            self::TooManyAttempts => 'Trop d\'essais. Demandez un nouveau code.',
        };
    }
}
