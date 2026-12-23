<?php

namespace App\Services\Auth;

use App\Enums\LoginChannel;
use App\Mail\LoginCodeMail;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\WhatsApp\WhatsAppSender;
use App\Services\WhatsApp\WhatsAppUnavailable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Codes de connexion à usage unique (F-01, F-02, NF-12), envoyés par WhatsApp ou e-mail (lots 11 et 12).
 *
 * Règles appliquées (config/alodo.php, clé "otp") :
 * - 6 chiffres, valables 10 minutes ;
 * - 5 essais au maximum par code ;
 * - code stocké haché, jamais en clair ;
 * - un nouveau code annule le précédent ;
 * - 3 envois au maximum par numéro toutes les 10 minutes, tous canaux confondus.
 *
 * Lot 12 : ce code sert à la première connexion et quand on a oublié son code PIN.
 */
class OtpService
{
    public function __construct(
        private WhatsAppSender $whatsapp,
    ) {}

    /**
     * Crée un code, l'envoie par le canal choisi et le renvoie (pour l'affichage en local uniquement).
     *
     * @param  string|null  $email  obligatoire pour le canal e-mail
     *
     * @throws TooManyCodeRequests
     * @throws WhatsAppUnavailable
     */
    public function send(string $phone, LoginChannel $channel = LoginChannel::WhatsApp, ?string $email = null): string
    {
        $config = config('alodo.otp');
        $limiterKey = 'otp-send:'.$phone;

        if (RateLimiter::tooManyAttempts($limiterKey, $config['max_sends_per_window'])) {
            throw new TooManyCodeRequests(RateLimiter::availableIn($limiterKey));
        }
        RateLimiter::hit($limiterKey, $config['send_window_minutes'] * 60);

        // random_int est un générateur sûr (cryptographique), contrairement à rand().
        $code = str_pad((string) random_int(0, 10 ** $config['length'] - 1), $config['length'], '0', STR_PAD_LEFT);

        // Lien magique (e-mail, compte existant seulement) : un jeton aléatoire, stocké haché comme le code.
        $linkToken = $channel === LoginChannel::Email && User::where('phone', $phone)->exists() ? Str::random(40) : null;

        // L'ancien code éventuel ne doit plus marcher.
        OtpCode::where('phone', $phone)->whereNull('consumed_at')->update(['consumed_at' => now()]);

        $otp = OtpCode::create([
            'phone' => $phone,
            'channel' => $channel->value,
            'code_hash' => Hash::make($code),
            'link_token_hash' => $linkToken ? Hash::make($linkToken) : null,
            'expires_at' => now()->addMinutes($config['ttl_minutes']),
        ]);

        match ($channel) {
            LoginChannel::WhatsApp => $this->whatsapp->sendLoginCode($phone, $code),
            LoginChannel::Email => Mail::to($email)->send(new LoginCodeMail(
                $code,
                $linkToken ? $this->magicLink($otp, $linkToken) : null,
                $config['ttl_minutes'],
            )),
        };

        return $code;
    }

    /**
     * Adresse « signée » : Laravel y ajoute une signature calculée avec APP_KEY.
     * Changer un seul caractère (l'identifiant, la date d'expiration) rend le lien invalide.
     */
    private function magicLink(OtpCode $otp, string $token): string
    {
        return URL::temporarySignedRoute(
            'login.link',
            now()->addMinutes((int) config('alodo.otp.ttl_minutes')),
            ['otp' => $otp->id, 'token' => $token],
        );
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

        // F-4 : on compte l'essai AVANT de comparer (même un bon code consomme un essai), en UNE requête
        // qui vérifie elle-même la limite : « attempts + 1 … where attempts < 5 ». Si deux essais arrivent
        // en même temps, la base les traite l'un après l'autre, et jamais plus de 5 ne sont comptés.
        $counted = OtpCode::whereKey($otp->id)
            ->where('attempts', '<', $maxAttempts)
            ->whereNull('consumed_at')
            ->increment('attempts');
        if ($counted === 0) {
            return OtpResult::TooManyAttempts;
        }
        $otp->refresh();

        if (! Hash::check($code, $otp->code_hash)) {
            return $otp->attempts >= $maxAttempts ? OtpResult::TooManyAttempts : OtpResult::Invalid;
        }

        // Usage unique, lui aussi atomique : si deux bons essais arrivent ensemble, un seul consomme le code.
        $consumed = OtpCode::whereKey($otp->id)->whereNull('consumed_at')->update(['consumed_at' => now()]);

        return $consumed === 1 ? OtpResult::Valid : OtpResult::Expired;
    }

    /**
     * Le lien magique de l'e-mail. Renvoie le numéro connecté, ou null si le lien est périmé ou déjà utilisé.
     * Usage unique, comme le code : un lien qui a servi (ou un code plus récent) ne marche plus.
     */
    public function consumeLink(int $otpId, string $token): ?string
    {
        $otp = OtpCode::whereKey($otpId)->whereNull('consumed_at')->first();

        if ($otp === null || $otp->link_token_hash === null || $otp->expires_at->isPast()
            || ! Hash::check($token, $otp->link_token_hash)) {
            return null;
        }

        // F-4 : usage unique atomique, comme le code.
        if (OtpCode::whereKey($otp->id)->whereNull('consumed_at')->update(['consumed_at' => now()]) !== 1) {
            return null;
        }

        return $otp->phone;
    }
}
