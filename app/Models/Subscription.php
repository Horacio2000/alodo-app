<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un abonnement payé (ou en cours de paiement) pour un groupe (F-21, RM-21). */
#[Fillable(['group_id', 'months', 'amount_fcfa', 'phone', 'status', 'reference', 'provider', 'provider_transaction_id', 'note', 'starts_on', 'ends_on', 'paid_at', 'created_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason'])]
class Subscription extends Model
{
    public const PENDING = 'en_attente';

    public const PAID = 'payee';

    public const FAILED = 'echouee';

    // Désactivé par un administrateur (lot 9) : la ligne reste, pour l'historique.
    public const CANCELLED = 'annulee';

    // Activé à la main par un administrateur, sans passer par un agrégateur.
    public const MANUAL = 'manuel';

    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'amount_fcfa' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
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

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
