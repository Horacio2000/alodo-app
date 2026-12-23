<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyCodeRequest;
use App\Models\User;
use App\Services\Auth\OtpResult;
use App\Services\Auth\OtpService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Saisie du code reçu, puis connexion (et création du compte à l'inscription).
 * Lot 11 : le code vient de WhatsApp ou de l'e-mail, et l'e-mail contient un lien magique.
 * Lot 12 : ensuite, la personne choisit son code PIN si elle n'en a pas (ou l'a oublié).
 */
class VerifyCodeController extends Controller
{
    use SendsLoginCode;

    public function show(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('otp');

        if (! $pending) {
            return redirect()->route('login');
        }

        $channel = LoginChannel::tryFrom($pending['channel'] ?? '') ?? LoginChannel::default();
        // Les autres canaux possibles, pour « Recevoir le code autrement ».
        // F-1 : pour une connexion, on propose l'e-mail même si on ne sait pas s'il y en a un dans le compte
        // (le dire révélerait le compte). Pour une inscription, seulement si une adresse a été tapée.
        $registering = ! empty($pending['register']);
        $others = array_values(array_filter(
            LoginChannel::enabled(),
            fn (LoginChannel $c) => $c !== $channel && ($c !== LoginChannel::Email || ! $registering || filled($pending['email'] ?? null)),
        ));

        return view('auth.verify', [
            'phone' => Phone::display($pending['phone']),
            'channel' => $channel,
            // F-1 : l'adresse n'est affichée que si la personne vient de la taper (inscription).
            'email' => $registering ? ($pending['email'] ?? null) : null,
            'others' => $others,
        ]);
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
        $viaWhatsApp = ($pending['channel'] ?? null) === LoginChannel::WhatsApp->value;

        // C-1 : un code d'inscription a pu partir vers une adresse e-mail tapée par n'importe qui.
        // S'il existe (déjà, ou entre-temps) un compte pour ce numéro, ce code n'y donne pas accès.
        if ($user !== null && ! empty($pending['register'])) {
            $request->session()->forget('otp');

            return redirect()->route('login.code')
                ->withInput(['phone' => Phone::display($pending['phone'])])
                ->with('status', 'Ce numéro a déjà un compte. Recevez un code pour vous connecter.');
        }

        if ($user === null) {
            // Nouveau compte : le nom (et l'e-mail éventuel) viennent du formulaire d'inscription.
            if (empty($pending['name'])) {
                return redirect()->route('register')->with('status', 'Créez votre compte pour continuer.');
            }

            $user = User::create([
                'name' => $pending['name'],
                'phone' => $pending['phone'],
                'email' => $pending['email'] ?? null,
                // C-1 : le numéro n'est « vérifié » que si le code est arrivé SUR ce numéro (WhatsApp).
                // Un code reçu par e-mail prouve l'adresse e-mail, pas la possession du numéro.
                'phone_verified_at' => $viaWhatsApp ? now() : null,
            ]);
        } elseif ($viaWhatsApp && $user->phone_verified_at === null) {
            $user->update(['phone_verified_at' => now()]);
        }

        return $this->logIn($request, $user);
    }

    /** « Renvoyer un code », par le même canal ou par un autre (« Recevoir le code autrement »). */
    public function resend(Request $request, OtpService $otp): RedirectResponse
    {
        $pending = $request->session()->get('otp');

        if (! $pending) {
            return redirect()->route('login');
        }

        $request->validate(['channel' => ['nullable', Rule::enum(LoginChannel::class)->only(LoginChannel::enabled())]]);
        $channel = LoginChannel::tryFrom((string) $request->input('channel'))
            ?? LoginChannel::tryFrom($pending['channel'] ?? '')
            ?? LoginChannel::default();

        $request->session()->put('otp.channel', $channel->value);

        // Connexion (F-1) : on relit le compte. Pas de compte, ou pas d'e-mail : rien n'est envoyé,
        // mais la réponse est la même que si le code était parti.
        if (empty($pending['register'])) {
            $user = User::firstWhere('phone', $pending['phone']);
            if ($user === null || ! $channel->availableFor($user)) {
                return $this->neutralCodeRedirect($pending['phone'], $channel);
            }

            return $this->sendCodeAndRedirect($otp, $pending['phone'], $channel, $user->email, neutral: true);
        }

        if ($channel === LoginChannel::Email && blank($pending['email'] ?? null)) {
            throw ValidationException::withMessages(['channel' => 'Indiquez une adresse e-mail à l\'inscription pour recevoir le code par e-mail.']);
        }

        return $this->sendCodeAndRedirect($otp, $pending['phone'], $channel, $pending['email'] ?? null);
    }

    /**
     * Lien magique de l'e-mail, étape 1 : une page avec un bouton « Me connecter ».
     *
     * Pourquoi pas une connexion directe dès l'ouverture du lien ? Certaines messageries (antivirus,
     * aperçus) ouvrent les liens toutes seules pour les vérifier : elles « useraient » le lien avant vous.
     * Un robot ouvre une page, mais n'appuie pas sur un bouton.
     */
    public function showLink(Request $request, int $otp): View
    {
        return view('auth.link', ['otp' => $otp, 'token' => (string) $request->query('token')]);
    }

    /** Lien magique, étape 2 : le bouton a été pressé. */
    public function consumeLink(Request $request, OtpService $otp): RedirectResponse
    {
        $data = $request->validate(['otp' => ['required', 'integer'], 'token' => ['required', 'string', 'size:40']]);

        $phone = $otp->consumeLink((int) $data['otp'], $data['token']);
        $user = $phone ? User::firstWhere('phone', $phone) : null;

        if ($user === null) {
            return redirect()->route('login')->withErrors(['code' => 'Ce lien a expiré ou a déjà servi. Demandez un nouveau code.']);
        }

        return $this->logIn($request, $user);
    }

    private function logIn(Request $request, User $user): RedirectResponse
    {
        $forgotPin = (bool) $request->session()->get('otp.forgot_pin', false);

        // "true" = se souvenir de l'appareil (30 jours, voir config/auth.php).
        Auth::login($user, remember: true);

        // Nouvel identifiant de session après connexion : protège contre le vol de session.
        $request->session()->regenerate();
        $request->session()->forget('otp');

        // Lot 12 : le code reçu vient de prouver que c'est bien la personne. Pendant cette session,
        // elle peut choisir un PIN sans taper l'ancien (utile quand on l'a oublié).
        $request->session()->put('pin_reset_ok', true);

        if (! $user->hasPin() || $forgotPin) {
            return redirect()->route('pin.edit')->with('status', $user->hasPin()
                ? 'Vous êtes connecté. Choisissez un nouveau code PIN.'
                : 'Vous êtes connecté. Choisissez maintenant votre code PIN : la prochaine fois, il suffira de le taper.');
        }

        return redirect()->intended(route('dashboard'));
    }
}
