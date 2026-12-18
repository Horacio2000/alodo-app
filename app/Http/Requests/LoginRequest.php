<?php

namespace App\Http\Requests;

use App\Enums\LoginChannel;
use App\Rules\BeninPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new BeninPhone],
            // Lot 11 : par où recevoir le code. Seuls les canaux activés dans la config sont acceptés.
            'channel' => ['nullable', Rule::enum(LoginChannel::class)->only(LoginChannel::enabled())],
        ];
    }

    public function attributes(): array
    {
        return ['channel' => 'le moyen de recevoir le code'];
    }

    public function channel(): LoginChannel
    {
        // Sans choix (ancien formulaire en cache, par exemple) : le canal par défaut.
        return LoginChannel::tryFrom((string) $this->validated('channel')) ?? LoginChannel::default();
    }
}
