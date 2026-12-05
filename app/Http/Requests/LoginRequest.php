<?php

namespace App\Http\Requests;

use App\Rules\BeninPhone;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new BeninPhone],
        ];
    }
}
