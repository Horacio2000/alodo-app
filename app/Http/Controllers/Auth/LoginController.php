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
            // F-1 : la même phrase pour tous. Compter les essais restants révélait qu'un compte existe.
            PinResult::Invalid => 'Numéro ou code PIN incorrect.',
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

        $user = User::firstWhere('phone', $phone);
        $channel = $request->channel();

        // L'adresse e-mail n'est PAS gardée en session : on la relit dans le compte au moment d'envoyer.
        $request->session()->put('otp', [
            'phone' => $phone,
            'channel' => $channel->value,
            // PIN oublié : après le code, on demandera directement un nouveau PIN.
            'forgot_pin' => $request->boolean('oubli'),
        ]);

        // F-1 : numéro inconnu, ou pas d'e-mail dans le compte : on n'envoie rien, mais on répond
        // exactement comme si le code était parti. La page rappelle qu'on peut créer un compte.
        if ($user === null || ! $channel->availableFor($user)) {
            return $this->neutralCodeRedirect($phone, $channel);
        }

        return $this->sendCodeAndRedirect($otp, $phone, $channel, $user->email, neutral: true);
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
