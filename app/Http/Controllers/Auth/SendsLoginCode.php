<?php

namespace App\Http\Controllers\Auth;

use App\Services\Auth\OtpService;
use App\Services\Auth\TooManyCodeRequests;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * Code partagé par l'inscription, la connexion et le renvoi de code.
 * Un "trait" PHP permet de réutiliser des méthodes dans plusieurs classes.
 */
trait SendsLoginCode
{
    protected function sendCodeAndRedirect(OtpService $otp, string $phone): RedirectResponse
    {
        try {
            $code = $otp->send($phone);
        } catch (TooManyCodeRequests $e) {
            $minutes = (int) ceil($e->retryAfterSeconds / 60);

            throw ValidationException::withMessages([
                'phone' => "Trop de codes demandés pour ce numéro. Réessayez dans {$minutes} minute(s).",
            ]);
        }

        $redirect = redirect()
            ->route('verify.show')
            ->with('status', 'Un code à '.config('alodo.otp.length').' chiffres a été envoyé par SMS au '.Phone::display($phone).'.');

        // Confort de développement : en local avec le faux SMS, on affiche le code à l'écran.
        // Jamais en production (app()->isLocal() est faux sur le serveur).
        if (app()->isLocal() && config('alodo.sms.driver') === 'log' && config('alodo.sms.show_code_in_local')) {
            $redirect->with('dev_code', $code);
        }

        return $redirect;
    }
}
