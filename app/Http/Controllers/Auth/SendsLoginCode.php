<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginChannel;
use App\Services\Auth\OtpService;
use App\Services\Auth\TooManyCodeRequests;
use App\Services\WhatsApp\WhatsAppUnavailable;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * Code partagé par l'inscription, la connexion et le renvoi de code.
 * Un "trait" PHP permet de réutiliser des méthodes dans plusieurs classes.
 */
trait SendsLoginCode
{
    protected function sendCodeAndRedirect(OtpService $otp, string $phone, LoginChannel $channel, ?string $email = null, bool $neutral = false): RedirectResponse
    {
        try {
            $code = $otp->send($phone, $channel, $email);
        } catch (TooManyCodeRequests $e) {
            $minutes = (int) ceil($e->retryAfterSeconds / 60);

            throw ValidationException::withMessages([
                'phone' => "Trop de codes demandés pour ce numéro. Réessayez dans {$minutes} minute(s).",
            ]);
        } catch (WhatsAppUnavailable) {
            throw ValidationException::withMessages([
                'channel' => 'WhatsApp n\'a pas pu envoyer le code. Choisissez l\'e-mail ou réessayez dans un instant.',
            ]);
        }

        $where = match ($channel) {
            LoginChannel::WhatsApp => 'sur WhatsApp au '.Phone::display($phone),
            LoginChannel::Email => 'par e-mail à '.$email,
        };

        $redirect = $neutral
            ? $this->neutralCodeRedirect($phone, $channel)
            : redirect()->route('verify.show')->with('status', 'Un code à '.config('alodo.otp.length')." chiffres a été envoyé {$where}.");

        // Confort de développement : en local avec les faux envois, on affiche le code à l'écran.
        // Jamais en production (app()->isLocal() est faux sur le serveur).
        if (app()->isLocal() && config('alodo.otp.show_code_in_local')) {
            $redirect->with('dev_code', $code);
        }

        return $redirect;
    }

    /**
     * F-1 : pour se connecter, la réponse est la MÊME que le numéro ait un compte ou non, avec ou sans
     * e-mail. Sinon, n'importe qui pourrait tester des numéros et savoir qui utilise Alodo (et voir son e-mail).
     */
    protected function neutralCodeRedirect(string $phone, LoginChannel $channel): RedirectResponse
    {
        $length = config('alodo.otp.length');
        $where = match ($channel) {
            LoginChannel::WhatsApp => 'sur WhatsApp au '.Phone::display($phone),
            LoginChannel::Email => 'à l\'adresse e-mail enregistrée dans le compte',
        };

        return redirect()->route('verify.show')->with('status', "Si ce numéro a un compte Alodo, un code à {$length} chiffres vient d'être envoyé {$where}. "
            .'Rien reçu ? Vérifiez le numéro, essayez l\'autre moyen, ou créez un compte.');
    }
}
