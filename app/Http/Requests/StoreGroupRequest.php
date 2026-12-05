<?php

namespace App\Http\Requests;

use App\Enums\Frequency;
use App\Enums\GroupType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGroupRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'type' => ['required', Rule::enum(GroupType::class)],
            // RM-03 : montants entiers en FCFA.
            'amount_fcfa' => ['required', 'integer', 'min:100', 'max:100000000'],
            'frequency' => ['required', Rule::enum(Frequency::class)],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            // On ne peut choisir qu'une de SES Mutuelles (RM-30).
            'mutuelle_id' => [
                'nullable',
                Rule::exists('mutuelles', 'id')->where('owner_user_id', $this->user()->id),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'amount_fcfa' => 'montant',
            'frequency' => 'fréquence',
            'starts_on' => 'date de début',
            'mutuelle_id' => 'Mutuelle',
        ];
    }
}
