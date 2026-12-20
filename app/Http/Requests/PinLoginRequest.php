<?php

namespace App\Http\Requests;

use App\Rules\BeninPhone;
use Illuminate\Foundation\Http\FormRequest;

/** Lot 12 : connexion par numéro + code PIN à 6 chiffres. */
class PinLoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new BeninPhone],
            'pin' => ['required', 'digits:'.config('alodo.pin.length')],
        ];
    }

    public function attributes(): array
    {
        return ['pin' => 'code PIN'];
    }
}
