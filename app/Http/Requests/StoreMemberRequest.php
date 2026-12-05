<?php

namespace App\Http\Requests;

use App\Rules\BeninPhone;
use Illuminate\Foundation\Http\FormRequest;

class StoreMemberRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', new BeninPhone],
            'shares' => ['required', 'integer', 'min:1', 'max:10'],
        ];
    }

    public function attributes(): array
    {
        return ['shares' => 'nombre de mains'];
    }
}
