<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validation commune à la création et à la modification d'une Mutuelle. */
class MutuelleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'rules_text' => ['nullable', 'string', 'max:20000'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('alodo.uploads.max_upload_kb'),
                'dimensions:max_width='.config('alodo.uploads.max_image_side').',max_height='.config('alodo.uploads.max_image_side')], // F-2
            // Specs 4.4 : règlement PDF limité à 2 Mo.
            'rules_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:'.config('alodo.uploads.rules_pdf_max_kb')],
            'remove_rules_pdf' => ['nullable', 'boolean'],
            // SEO : une case cochée envoie « 1 » ; décochée, elle n'envoie rien (= privée).
            'is_public' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'rules_text' => 'règlement',
            'rules_pdf' => 'règlement PDF',
            'banner' => 'bannière',
        ];
    }
}
