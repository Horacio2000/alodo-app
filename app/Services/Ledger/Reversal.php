<?php

namespace App\Services\Ledger;

use App\Enums\OperationType;
use App\Models\Operation;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Crée la ligne "annulation" d'une opération (RM-04). Sert aux cotisations, aux pénalités
 * et à la caisse sociale : l'erreur ET sa correction restent visibles dans le journal.
 */
class Reversal
{
    public static function create(Operation $operation, string $reason, User $actor): Operation
    {
        return Operation::create([
            'group_id' => $operation->group_id,
            'membership_id' => $operation->membership_id,
            'type' => OperationType::Annulation,
            'amount_fcfa' => $operation->amount_fcfa,
            'paid_on' => now()->toDateString(),
            'reverses_id' => $operation->id,
            'note' => $reason,
            'client_uuid' => (string) Str::uuid(),
            'created_by' => $actor->id,
        ]);
    }
}
