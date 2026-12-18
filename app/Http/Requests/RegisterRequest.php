<?php

namespace App\Http\Requests;

use App\Enums\LoginChannel;
use App\Rules\BeninPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            // Lot 11 : l'e-mail est facultatif… sauf si on veut recevoir le code par e-mail.
            'email' => ['nullable', 'required_if:channel,email', 'email', 'max:120', Rule::unique('users', 'email')],
            'channel' => ['nullable', Rule::enum(LoginChannel::class)->only(LoginChannel::enabled())],
        ];
    }

    public function attributes(): array
    {
        return ['email' => 'l\'adresse e-mail', 'channel' => 'le moyen de recevoir le code'];
    }

    public function messages(): array
    {
        return ['email.required_if' => 'Indiquez votre adresse e-mail pour recevoir le code par e-mail.'];
    }

    public function channel(): LoginChannel
    {
        // Sans choix (ancien formulaire en cache, par exemple) : le canal par défaut.
        return LoginChannel::tryFrom((string) $this->validated('channel')) ?? LoginChannel::default();
    }
}
