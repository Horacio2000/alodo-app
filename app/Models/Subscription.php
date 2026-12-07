<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un abonnement payé (ou en cours de paiement) pour un groupe (F-21, RM-21). */
#[Fillable(['group_id', 'months', 'amount_fcfa', 'phone', 'status', 'reference', 'provider', 'starts_on', 'ends_on', 'paid_at', 'created_by'])]
class Subscription extends Model
{
    public const PENDING = 'en_attente';

    public const PAID = 'payee';

    public const FAILED = 'echouee';

    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'amount_fcfa' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
