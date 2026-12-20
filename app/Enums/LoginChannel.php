<?php

namespace App\Enums;

use App\Models\User;

/**
 * Par où part le code de connexion (lot 11).
 *
 * WhatsApp et l'e-mail coûtent (presque) rien. Lot 12 : le SMS a été retiré, trop cher.
 * Au quotidien, on se connecte avec son code PIN : ce code reçu ne sert qu'à la première
 * connexion et quand on a oublié son PIN.
 */
enum LoginChannel: string
{
    case WhatsApp = 'whatsapp';
    case Email = 'email';

    public function label(): string
    {
        return match ($this) {
            self::WhatsApp => 'WhatsApp',
            self::Email => 'E-mail',
        };
    }

    /** Petite phrase sous le choix, sur le formulaire. */
    public function hint(): string
    {
        return match ($this) {
            self::WhatsApp => 'Recommandé : le code arrive dans WhatsApp, sur ce numéro.',
            self::Email => 'Un code et un lien de connexion, dans votre boîte e-mail.',
        };
    }

    /** « par WhatsApp », « par e-mail » : pour les messages à l'écran. */
    public function byLabel(): string
    {
        return match ($this) {
            self::WhatsApp => 'par WhatsApp',
            self::Email => 'par e-mail',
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
        return self::enabled()[0] ?? self::Email;
    }

    /** Ce compte peut-il recevoir un code par ce canal ? (l'e-mail demande une adresse enregistrée) */
    public function availableFor(?User $user): bool
    {
        return $this !== self::Email || filled($user?->email);
    }
}
