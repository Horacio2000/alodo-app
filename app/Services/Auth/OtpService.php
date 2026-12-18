<?php

namespace App\Services\Auth;

use App\Enums\LoginChannel;
use App\Mail\LoginCodeMail;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\Sms\SmsBudget;
use App\Services\Sms\SmsUnavailable;
use App\Services\WhatsApp\WhatsAppSender;
use App\Services\WhatsApp\WhatsAppUnavailable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Codes de connexion à usage unique (F-01, F-02, NF-12), envoyés par WhatsApp, e-mail ou SMS (lot 11).
 *
 * Règles appliquées (config/alodo.php, clé "otp") :
 * - 6 chiffres, valables 10 minutes ;
 * - 5 essais au maximum par code ;
 * - code stocké haché, jamais en clair ;
 * - un nouveau code annule le précédent ;
 * - 3 envois au maximum par numéro toutes les 10 minutes, tous canaux confondus.
 *
 * Le SMS passe par SmsBudget : il est compté et refusé si le plafond mensuel d'Alodo est atteint.
 */
class OtpService
{
    public function __construct(
        private WhatsAppSender $whatsapp,
        private SmsBudget $sms,
    ) {}

    /**
     * Crée un code, l'envoie par le canal choisi et le renvoie (pour l'affichage en local uniquement).
     *
     * @param  string|null  $email  obligatoire pour le canal e-mail
     *
     * @throws TooManyCodeRequests
     * @throws SmsUnavailable
     * @throws WhatsAppUnavailable
     */
    public function send(string $phone, LoginChannel $channel = LoginChannel::Sms, ?string $email = null): string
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
            LoginChannel::Sms => $this->sms->sendLoginCode(
                $phone,
                "Alodo : votre code de connexion est {$code}. Il expire dans {$config['ttl_minutes']} minutes. Ne le partagez avec personne.",
            ),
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

        $otp->update(['consumed_at' => now()]);

        return $otp->phone;
    }
}
