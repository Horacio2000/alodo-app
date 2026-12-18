<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Connexion par numéro + code reçu par WhatsApp, e-mail ou SMS (F-02, lot 11). */
class LoginController extends Controller
{
    use SendsLoginCode;

    public function create(): View
    {
        return view('auth.login', ['channels' => LoginChannel::enabled(), 'default' => LoginChannel::default()]);
    }

    public function store(LoginRequest $request, OtpService $otp): RedirectResponse
    {
        $phone = Phone::normalize($request->validated('phone'));

        // Pas de compte pour ce numéro : on envoie vers l'inscription, numéro déjà rempli.
        // (Choix de simplicité pour l'utilisateur, plutôt que d'envoyer un SMS pour rien.)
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
                'channel' => 'Aucune adresse e-mail n\'est enregistrée pour ce compte. Choisissez un autre moyen, puis ajoutez votre e-mail dans votre profil.',
            ]);
        }

        $request->session()->put('otp', ['phone' => $phone, 'channel' => $channel->value, 'email' => $user->email]);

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
