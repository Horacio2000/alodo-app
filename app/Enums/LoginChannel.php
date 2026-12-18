<?php

namespace App\Enums;

use App\Models\User;

/**
 * Par où part le code de connexion (lot 11).
 *
 * WhatsApp et l'e-mail coûtent (presque) rien ; le SMS coûte cher et n'est qu'un secours,
 * utilisé seulement si la personne le demande.
 */
enum LoginChannel: string
{
    case WhatsApp = 'whatsapp';
    case Email = 'email';
    case Sms = 'sms';

    public function label(): string
    {
        return match ($this) {
            self::WhatsApp => 'WhatsApp',
            self::Email => 'E-mail',
            self::Sms => 'SMS',
        };
    }

    /** Petite phrase sous le choix, sur le formulaire. */
    public function hint(): string
    {
        return match ($this) {
            self::WhatsApp => 'Recommandé : le code arrive dans WhatsApp, sur ce numéro.',
            self::Email => 'Un code et un lien de connexion, dans votre boîte e-mail.',
            self::Sms => 'En secours seulement, si WhatsApp et l\'e-mail ne marchent pas.',
        };
    }

    /** « par WhatsApp », « par e-mail », « par SMS » : pour les messages à l'écran. */
    public function byLabel(): string
    {
        return match ($this) {
            self::WhatsApp => 'par WhatsApp',
            self::Email => 'par e-mail',
            self::Sms => 'par SMS',
        };
    }

    /**
     * Les canaux proposés, dans l'ordre de config/alodo.php (LOGIN_CHANNELS dans .env).
     *
     * @return list<self>
     */
    public static function enabled(): array
    {
        return array_values(array_filter(array_map(
            fn (string $value) => self::tryFrom(trim($value)),
            config('alodo.login.channels'),
        )));
    }

    /** Le canal choisi par défaut : le premier proposé (WhatsApp en temps normal). */
    public static function default(): self
    {
        return self::enabled()[0] ?? self::Sms;
    }

    /** Ce compte peut-il recevoir un code par ce canal ? (l'e-mail demande une adresse enregistrée) */
    public function availableFor(?User $user): bool
    {
        return $this !== self::Email || filled($user?->email);
    }
}
