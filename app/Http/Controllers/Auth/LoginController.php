<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Connexion par numéro + code SMS (F-02). */
class LoginController extends Controller
{
    use SendsLoginCode;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, OtpService $otp): RedirectResponse
    {
        $phone = Phone::normalize($request->validated('phone'));

        // Pas de compte pour ce numéro : on envoie vers l'inscription, numéro déjà rempli.
        // (Choix de simplicité pour l'utilisateur, plutôt que d'envoyer un SMS pour rien.)
        if (! User::where('phone', $phone)->exists()) {
            return redirect()
                ->route('register')
                ->withInput(['phone' => $request->validated('phone')])
                ->with('status', 'Aucun compte pour ce numéro. Inscrivez-vous en une minute.');
        }

        $request->session()->put('otp', ['phone' => $phone]);

        return $this->sendCodeAndRedirect($otp, $phone);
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
