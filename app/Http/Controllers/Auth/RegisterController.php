<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Services\Auth\OtpService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Inscription du responsable (F-01) : nom + numéro, puis code SMS.
 * Le compte n'est créé qu'APRÈS la saisie du bon code : on est ainsi sûr
 * que la personne possède bien ce numéro.
 */
class RegisterController extends Controller
{
    use SendsLoginCode;

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, OtpService $otp): RedirectResponse
    {
        $phone = Phone::normalize($request->validated('phone'));

        // On garde le numéro et le nom en session le temps de vérifier le code.
        $request->session()->put('otp', [
            'phone' => $phone,
            'name' => $request->validated('name'),
        ]);

        return $this->sendCodeAndRedirect($otp, $phone);
    }
}
