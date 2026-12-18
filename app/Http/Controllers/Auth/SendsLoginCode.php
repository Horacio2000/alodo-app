<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginChannel;
use App\Services\Auth\OtpService;
use App\Services\Auth\TooManyCodeRequests;
use App\Services\Sms\SmsUnavailable;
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
    protected function sendCodeAndRedirect(OtpService $otp, string $phone, LoginChannel $channel, ?string $email = null): RedirectResponse
    {
        try {
            $code = $otp->send($phone, $channel, $email);
        } catch (TooManyCodeRequests $e) {
            $minutes = (int) ceil($e->retryAfterSeconds / 60);

            throw ValidationException::withMessages([
                'phone' => "Trop de codes demandés pour ce numéro. Réessayez dans {$minutes} minute(s).",
            ]);
        } catch (SmsUnavailable $e) {
            throw ValidationException::withMessages(['channel' => $e->getMessage()]);
        } catch (WhatsAppUnavailable) {
            throw ValidationException::withMessages([
                'channel' => 'WhatsApp n\'a pas pu envoyer le code. Choisissez l\'e-mail ou réessayez dans un instant.',
            ]);
        }

        $where = match ($channel) {
            LoginChannel::WhatsApp => 'sur WhatsApp au '.Phone::display($phone),
            LoginChannel::Email => 'par e-mail à '.$email,
            LoginChannel::Sms => 'par SMS au '.Phone::display($phone),
        };

        $redirect = redirect()
            ->route('verify.show')
            ->with('status', 'Un code à '.config('alodo.otp.length')." chiffres a été envoyé {$where}.");

        // Confort de développement : en local avec les faux envois, on affiche le code à l'écran.
        // Jamais en production (app()->isLocal() est faux sur le serveur).
        if (app()->isLocal() && config('alodo.sms.show_code_in_local')) {
            $redirect->with('dev_code', $code);
        }

        return $redirect;
    }
}
