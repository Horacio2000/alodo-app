<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            // Lot 11 : l'e-mail permet de recevoir un code de connexion si WhatsApp ne marche pas.
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('alodo.uploads.max_upload_kb'),
                'dimensions:max_width='.config('alodo.uploads.max_image_side').',max_height='.config('alodo.uploads.max_image_side')], // F-2
        ];
    }
}
