<?php

namespace App\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Numéros de téléphone béninois (specs, section 8).
 *
 * Depuis 2024, un numéro béninois a 10 chiffres et commence par 01 (0197000000).
 * On le stocke toujours au même format international : +2290197000000.
 * Ainsi "01 97 00 00 00", "0197000000" et "+229 01 97 00 00 00" désignent
 * la même personne, et la contrainte d'unicité en base fonctionne.
 *
 * La bibliothèque libphonenumber (celle de Google) connaît les règles de chaque pays.
 */
class Phone
{
    /**
     * Renvoie le numéro au format +229XXXXXXXXXX, ou null s'il n'est pas un numéro béninois valide.
     */
    public static function normalize(?string $input): ?string
    {
        if (blank($input)) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();
        $country = config('alodo.phone.country');

        try {
            $number = $util->parse($input, $country);
        } catch (NumberParseException) {
            return null;
        }

        // On n'accepte que les numéros du Bénin (et valides).
        if (! $util->isValidNumber($number) || $util->getRegionCodeForNumber($number) !== $country) {
            return null;
        }

        return $util->format($number, PhoneNumberFormat::E164);
    }

    /** Format lisible pour l'écran : +2290197000000 donne "01 97 00 00 00". */
    public static function display(?string $e164): string
    {
        if (blank($e164)) {
            return '';
        }

        $local = str_starts_with($e164, config('alodo.phone.prefix'))
            ? substr($e164, strlen(config('alodo.phone.prefix')))
            : $e164;

        return trim(chunk_split($local, 2, ' '));
    }
}
