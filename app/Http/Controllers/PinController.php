<?php

namespace App\Http\Controllers;

use App\Services\Audit\AuditLogger;
use App\Services\Auth\PinService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Choisir ou changer son code PIN à 6 chiffres (lot 12).
 *
 * - Première fois : juste après la connexion par code reçu, on demande de choisir un PIN.
 * - PIN oublié : on se connecte avec un code reçu par WhatsApp ou e-mail, puis on choisit un nouveau PIN.
 * - Changer son PIN depuis le profil : on tape l'ancien d'abord (sauf juste après un code reçu),
 *   pour qu'une personne qui emprunte le téléphone déverrouillé ne puisse pas le changer.
 */
class PinController extends Controller
{
    public function edit(Request $request): View
    {
        return view('pin.edit', [
            'user' => $request->user(),
            'needsCurrent' => $this->needsCurrent($request),
        ]);
    }

    public function update(Request $request, PinService $pins): RedirectResponse
    {
        $user = $request->user();
        $length = config('alodo.pin.length');

        $data = $request->validate([
            'current_pin' => [$this->needsCurrent($request) ? 'required' : 'nullable', 'digits:'.$length],
            // "confirmed" : le champ pin_confirmation doit être identique (on tape deux fois pour éviter une faute de frappe).
            'pin' => ['required', 'digits:'.$length, 'confirmed'],
        ], [], ['current_pin' => 'code PIN actuel', 'pin' => 'nouveau code PIN']);

        if ($this->needsCurrent($request) && ! Hash::check($data['current_pin'], $user->pin_hash)) {
            throw ValidationException::withMessages(['current_pin' => 'Le code PIN actuel est incorrect.']);
        }

        if ($reason = PinService::weakness($data['pin'], $user->phone)) {
            throw ValidationException::withMessages(['pin' => $reason.' Choisissez un code plus difficile à deviner.']);
        }

        $first = ! $user->hasPin();
        $pins->set($user, $data['pin']);
        $request->session()->forget('pin_reset_ok');

        // Le journal garde la trace (jamais le PIN lui-même).
        AuditLogger::record($first ? 'pin.created' : 'pin.changed', $user);

        return redirect()->route('dashboard')->with('status', $first
            ? 'Votre code PIN est prêt. La prochaine fois, connectez-vous avec votre numéro et ce code.'
            : 'Votre code PIN a été changé.');
    }

    /** L'ancien PIN est demandé, sauf s'il n'y en a pas encore ou si un code reçu vient de prouver l'identité. */
    private function needsCurrent(Request $request): bool
    {
        return $request->user()->hasPin() && ! $request->session()->get('pin_reset_ok', false);
    }
}
