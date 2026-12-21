<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Support\PaymentDate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContributionRequest extends FormRequest
{
    public function rules(): array
    {
        $group = $this->route('group');

        return [
            // Le membre doit être un membre ACTIF de CE groupe (cloisonnement, NF-11).
            'membership_id' => ['required', Rule::exists('memberships', 'id')->where('group_id', $group->id)->where('active', true)],
            'amount_fcfa' => ['required', 'integer', 'min:1', 'max:100000000'], // RM-03 : entier
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_on' => PaymentDate::rules($group), // QA-06 : entre le début du groupe et aujourd'hui
            'client_uuid' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return PaymentDate::messages($this->route('group'));
    }

    public function attributes(): array
    {
        return [
            'membership_id' => 'membre',
            'amount_fcfa' => 'montant',
            'method' => 'moyen de paiement',
            'paid_on' => 'date du paiement',
        ];
    }
}
