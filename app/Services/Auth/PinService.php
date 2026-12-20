<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Le code PIN à 6 chiffres (lot 12).
 *
 * Pourquoi un PIN en plus du code reçu ? Le code reçu coûte un message (WhatsApp ou e-mail) à chaque
 * connexion et dépend du réseau. Le PIN se tape tout de suite, sans rien recevoir. Le code reçu reste
 * là pour la première connexion et quand on a oublié son PIN.
 *
 * Sécurité :
 * - le PIN est stocké haché (Hash::make, comme un mot de passe), jamais en clair ;
 * - 6 chiffres = 1 million de possibilités : c'est peu, donc on bloque après 5 erreurs de suite
 *   pendant 15 minutes (config/alodo.php, clé "pin"). Deviner au hasard devient impossible en pratique ;
 * - les PIN trop faciles (111111, 123456, la fin de son numéro…) sont refusés.
 */
class PinService
{
    public function attempt(User $user, string $pin): PinResult
    {
        if (! $user->hasPin()) {
            return PinResult::NotSet;
        }

        // Transaction + verrou : deux essais envoyés en même temps ne peuvent pas contourner le compteur.
        return DB::transaction(function () use ($user, $pin) {
            $user = User::whereKey($user->id)->lockForUpdate()->first();

            if ($user->pin_locked_until?->isFuture()) {
                return PinResult::Locked;
            }

            if (Hash::check($pin, $user->pin_hash)) {
                $user->forceFill(['pin_failed_attempts' => 0, 'pin_locked_until' => null])->save();

                return PinResult::Valid;
            }

            $failed = $user->pin_failed_attempts + 1;
            $locked = $failed >= config('alodo.pin.max_attempts');
            $user->forceFill([
                // Une fois bloqué, le compteur repart de zéro pour la période suivante.
                'pin_failed_attempts' => $locked ? 0 : $failed,
                'pin_locked_until' => $locked ? now()->addMinutes(config('alodo.pin.lock_minutes')) : null,
            ])->save();

            return $locked ? PinResult::Locked : PinResult::Invalid;
        });
    }

    /** Essais restants avant le blocage (pour le prévenir). */
    public function attemptsLeft(User $user): int
    {
        return max(0, config('alodo.pin.max_attempts') - $user->fresh()->pin_failed_attempts);
    }

    /** Minutes restantes de blocage, arrondies au-dessus. */
    public function lockedMinutes(User $user): int
    {
        $until = $user->fresh()->pin_locked_until;

        return $until?->isFuture() ? (int) ceil(now()->diffInSeconds($until) / 60) : 0;
    }

    public function set(User $user, string $pin): void
    {
        $user->forceFill([
            'pin_hash' => Hash::make($pin),
            'pin_set_at' => now(),
            'pin_failed_attempts' => 0,
            'pin_locked_until' => null,
        ])->save();
    }

    /**
     * Un PIN trop facile à deviner ? Renvoie la raison, ou null s'il est accepté.
     * Ce sont les premiers PIN qu'un voleur de téléphone essaierait.
     */
    public static function weakness(string $pin, ?string $phone = null): ?string
    {
        if (count(array_unique(str_split($pin))) === 1) {
            return 'Ce code PIN répète le même chiffre.';
        }

        // Suites qui montent ou descendent : 123456, 234567, 987654…
        $up = '0123456789012345';
        if (str_contains($up, $pin) || str_contains(strrev($up), $pin)) {
            return 'Ce code PIN est une suite de chiffres.';
        }

        // Motifs répétés : 121212, 123123.
        if (str_repeat(substr($pin, 0, 2), 3) === $pin || str_repeat(substr($pin, 0, 3), 2) === $pin) {
            return 'Ce code PIN répète le même motif.';
        }

        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits !== '' && str_ends_with($digits, $pin)) {
            return 'Ce code PIN est la fin de votre numéro de téléphone.';
        }

        return null;
    }
}
