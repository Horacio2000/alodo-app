<?php

namespace App\Http\Requests;

use App\Rules\BeninPhone;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Une "Form Request" regroupe les règles de validation d'un formulaire.
 * Si une règle échoue, Laravel renvoie automatiquement sur le formulaire
 * avec les messages d'erreur : le contrôleur ne reçoit que des données valides.
 */
class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', new BeninPhone],
        ];
    }
}
