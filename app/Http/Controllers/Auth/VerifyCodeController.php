<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyCodeRequest;
use App\Models\User;
use App\Services\Auth\OtpResult;
use App\Services\Auth\OtpService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Saisie du code reçu par SMS, puis connexion (et création du compte à l'inscription). */
class VerifyCodeController extends Controller
{
    use SendsLoginCode;

    public function show(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('otp');

        if (! $pending) {
            return redirect()->route('login');
        }

        return view('auth.verify', ['phone' => Phone::display($pending['phone'])]);
    }

    public function store(VerifyCodeRequest $request, OtpService $otp): RedirectResponse
    {
        $pending = $request->session()->get('otp');

        if (! $pending) {
            return redirect()->route('login');
        }

        $result = $otp->verify($pending['phone'], $request->validated('code'));

        if ($result !== OtpResult::Valid) {
            return back()->withErrors(['code' => $result->message()]);
        }

        $user = User::firstWhere('phone', $pending['phone']);

        if ($user === null) {
            // Nouveau compte : le nom vient du formulaire d'inscription.
            if (empty($pending['name'])) {
                return redirect()->route('register')->with('status', 'Créez votre compte pour continuer.');
            }

            $user = User::create([
                'name' => $pending['name'],
                'phone' => $pending['phone'],
                'phone_verified_at' => now(),
            ]);
        } elseif ($user->phone_verified_at === null) {
            $user->update(['phone_verified_at' => now()]);
        }

        // "true" = se souvenir de l'appareil (30 jours, voir config/auth.php).
        Auth::login($user, remember: true);

        // Nouvel identifiant de session après connexion : protège contre le vol de session.
        $request->session()->regenerate();
        $request->session()->forget('otp');

        return redirect()->intended(route('dashboard'));
    }

    public function resend(Request $request, OtpService $otp): RedirectResponse
    {
        $pending = $request->session()->get('otp');

        if (! $pending) {
            return redirect()->route('login');
        }

        return $this->sendCodeAndRedirect($otp, $pending['phone']);
    }
}
