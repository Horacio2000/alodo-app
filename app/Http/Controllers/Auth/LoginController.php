<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\PinLoginRequest;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Services\Auth\PinResult;
use App\Services\Auth\PinService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Connexion (F-02).
 *
 * Lot 12 : au quotidien, numéro + code PIN à 6 chiffres. Rien à recevoir, rien à payer.
 * Le code reçu par WhatsApp ou e-mail (lot 11) sert pour la première connexion et le PIN oublié.
 */
class LoginController extends Controller
{
    use SendsLoginCode;

    /** Le formulaire habituel : numéro + code PIN. */
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(PinLoginRequest $request, PinService $pins): RedirectResponse
    {
        $user = User::firstWhere('phone', Phone::normalize($request->validated('phone')));

        $result = $user ? $pins->attempt($user, $request->validated('pin')) : PinResult::Invalid;

        $error = match ($result) {
            PinResult::Valid => null,
            // QA-18 : même message qu'un numéro inconnu, pour ne pas révéler qu'un numéro est inscrit.
            // La page rappelle juste en dessous : « Première connexion, ou pas encore de code PIN ? Recevoir un code ».
            PinResult::NotSet => 'Numéro ou code PIN incorrect.',
            PinResult::Locked => 'Trop d\'erreurs : le code PIN est bloqué '.$pins->lockedMinutes($user).' minute(s). '
                .'Vous pouvez aussi recevoir un code par WhatsApp ou e-mail et choisir un nouveau PIN.',
            PinResult::Invalid => 'Numéro ou code PIN incorrect.'
                .($user?->hasPin() ? ' Il vous reste '.$pins->attemptsLeft($user).' essai(s) avant un blocage de '.config('alodo.pin.lock_minutes').' minutes.' : ''),
        };

        if ($error) {
            throw ValidationException::withMessages(['pin' => $error]);
        }

        // "true" = se souvenir de l'appareil (30 jours). Nouvel identifiant de session : protège contre le vol de session.
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Recevoir un code par WhatsApp ou e-mail : première connexion, ou PIN oublié (?oubli=1).
     * Après ce code, la personne choisit (ou rechoisit) son code PIN.
     */
    public function createCode(Request $request): View
    {
        return view('auth.code', [
            'channels' => LoginChannel::enabled(),
            'default' => LoginChannel::default(),
            'forgot' => $request->boolean('oubli'),
        ]);
    }

    public function storeCode(LoginRequest $request, OtpService $otp): RedirectResponse
    {
        $phone = Phone::normalize($request->validated('phone'));

        // Pas de compte pour ce numéro : on envoie vers l'inscription, numéro déjà rempli.
        $user = User::firstWhere('phone', $phone);
        if ($user === null) {
            return redirect()
                ->route('register')
                ->withInput(['phone' => $request->validated('phone')])
                ->with('status', 'Aucun compte pour ce numéro. Inscrivez-vous en une minute.');
        }

        $channel = $request->channel();
        if (! $channel->availableFor($user)) {
            throw ValidationException::withMessages([
                'channel' => 'Aucune adresse e-mail n\'est enregistrée pour ce compte. Choisissez WhatsApp, puis ajoutez votre e-mail dans votre profil.',
            ]);
        }

        $request->session()->put('otp', [
            'phone' => $phone,
            'channel' => $channel->value,
            'email' => $user->email,
            // PIN oublié : après le code, on demandera directement un nouveau PIN.
            'forgot_pin' => $request->boolean('oubli'),
        ]);

        return $this->sendCodeAndRedirect($otp, $phone, $channel, $user->email);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        // On invalide la session et on renouvelle le jeton CSRF (bonne pratique de sécurité).
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
