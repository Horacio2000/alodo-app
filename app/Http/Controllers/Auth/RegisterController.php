<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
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

        // On garde le numéro et le nom en session le temps de vérifier le code.
        $email = $request->validated('email') ?: null;
        $request->session()->put('otp', [
            'phone' => $phone,
            'name' => $request->validated('name'),
            'email' => $email,
            'channel' => $request->channel()->value,
        ]);

        return $this->sendCodeAndRedirect($otp, $phone, $request->channel(), $email);
    }
}
