<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Inscription du responsable (F-01) : nom + numéro (+ e-mail facultatif), puis code
 * par WhatsApp ou e-mail (lot 11), puis choix du code PIN (lot 12).
 * Le compte n'est créé qu'APRÈS la saisie du bon code : on est ainsi sûr
 * que la personne possède bien ce numéro.
 */
class RegisterController extends Controller
{
    use SendsLoginCode;

    public function create(): View
    {
        return view('auth.register', ['channels' => LoginChannel::enabled(), 'default' => LoginChannel::default()]);
    }

    public function store(RegisterRequest $request, OtpService $otp): RedirectResponse
    {
        $phone = Phone::normalize($request->validated('phone'));

        // Sécurité (C-1) : ce numéro a déjà un compte. On n'envoie RIEN à l'adresse tapée dans ce
        // formulaire : sinon n'importe qui pourrait recevoir un code et entrer dans le compte d'un autre.
        // La connexion par code, elle, écrit seulement au numéro ou à l'e-mail enregistrés dans le compte.
        if (User::where('phone', $phone)->exists()) {
            return redirect()
                ->route('login.code')
                ->withInput(['phone' => $request->validated('phone')])
                ->with('status', 'Ce numéro a déjà un compte. Recevez un code pour vous connecter.');
        }

        // On garde le numéro et le nom en session le temps de vérifier le code.
        $email = $request->validated('email') ?: null;
        $request->session()->put('otp', [
            'phone' => $phone,
            'name' => $request->validated('name'),
            'email' => $email,
            'channel' => $request->channel()->value,
            // C-1 : ce code sert à CRÉER un compte, jamais à entrer dans un compte existant.
            'register' => true,
        ]);

        return $this->sendCodeAndRedirect($otp, $phone, $request->channel(), $email);
    }
}
