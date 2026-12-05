<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Règle de validation : le champ doit être un numéro béninois valide.
 * Utilisation dans une requête : 'phone' => ['required', new BeninPhone]
 */
class BeninPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || Phone::normalize($value) === null) {
            $fail('Entrez un numéro béninois valide à 10 chiffres, par exemple 01 97 00 00 00.');
        }
    }
}
