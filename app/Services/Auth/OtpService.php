<?php

namespace App\Services\Auth;

use App\Models\OtpCode;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Codes de connexion à usage unique envoyés par SMS (F-01, F-02, NF-12).
 *
 * Règles appliquées (config/alodo.php, clé "otp") :
 * - 6 chiffres, valables 10 minutes ;
 * - 5 essais au maximum par code ;
 * - code stocké haché, jamais en clair ;
 * - un nouveau code annule le précédent ;
 * - 3 envois au maximum par numéro toutes les 10 minutes (contre les abus et le coût des SMS).
 */
class OtpService
{
    public function __construct(private SmsSender $sms) {}

    /**
     * Crée un code, l'envoie par SMS et le renvoie (pour l'affichage en local uniquement).
     *
     * @throws TooManyCodeRequests
     */
    public function send(string $phone): string
    {
        $config = config('alodo.otp');
        $limiterKey = 'otp-send:'.$phone;

        if (RateLimiter::tooManyAttempts($limiterKey, $config['max_sends_per_window'])) {
            throw new TooManyCodeRequests(RateLimiter::availableIn($limiterKey));
        }
        RateLimiter::hit($limiterKey, $config['send_window_minutes'] * 60);

        // random_int est un générateur sûr (cryptographique), contrairement à rand().
        $code = str_pad((string) random_int(0, 10 ** $config['length'] - 1), $config['length'], '0', STR_PAD_LEFT);

        // L'ancien code éventuel ne doit plus marcher.
        OtpCode::where('phone', $phone)->whereNull('consumed_at')->update(['consumed_at' => now()]);

        OtpCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes($config['ttl_minutes']),
        ]);

        $this->sms->send($phone, "Alodo : votre code de connexion est {$code}. Il expire dans {$config['ttl_minutes']} minutes. Ne le partagez avec personne.");

        return $code;
    }

    public function verify(string $phone, string $code): OtpResult
    {
        $maxAttempts = config('alodo.otp.max_attempts');

        $otp = OtpCode::where('phone', $phone)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($otp === null || $otp->expires_at->isPast()) {
            return OtpResult::Expired;
        }

        if ($otp->attempts >= $maxAttempts) {
            return OtpResult::TooManyAttempts;
        }

        // On compte l'essai AVANT de comparer : même un bon code consomme un essai.
        $otp->increment('attempts');

        if (! Hash::check($code, $otp->code_hash)) {
            return $otp->attempts >= $maxAttempts ? OtpResult::TooManyAttempts : OtpResult::Invalid;
        }

        // Usage unique : le code ne pourra plus resservir.
        $otp->update(['consumed_at' => now()]);

        return OtpResult::Valid;
    }
}
