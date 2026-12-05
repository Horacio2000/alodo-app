<?php

namespace App\Models;

use App\Enums\OperationType;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * Une ligne du journal d'opérations. Elle est INALTÉRABLE (NF-13) :
 * le modèle refuse toute modification et toute suppression, même par erreur dans le code.
 * Pour corriger, on crée une opération "annulation" (voir ContributionService::cancel).
 */
#[Fillable([
    'group_id', 'membership_id', 'turn_id', 'type', 'amount_fcfa', 'paid_on', 'period_due_on',
    'method', 'reverses_id', 'related_id', 'note', 'client_uuid', 'created_by',
])]
class Operation extends Model
{
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'type' => OperationType::class,
            'method' => PaymentMethod::class,
            'amount_fcfa' => 'integer',
            'paid_on' => 'date',
            'period_due_on' => 'date',
            'created_at' => 'datetime',
        ];
    }

    /**
     * "booted" s'exécute une fois au chargement du modèle : on y branche
     * des garde-fous qui bloquent update() et delete().
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Une opération ne se modifie jamais : créez une annulation.'));
        static::deleting(fn () => throw new LogicException('Une opération ne se supprime jamais : créez une annulation.'));
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function turn(): BelongsTo
    {
        return $this->belongsTo(Turn::class);
    }

    /** Les opérations liées à celle-ci (ex. le supplément de commission d'une cotisation). */
    public function related(): HasMany
    {
        return $this->hasMany(Operation::class, 'related_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** L'annulation qui vise cette opération, s'il y en a une. */
    public function reversal(): HasOne
    {
        return $this->hasOne(Operation::class, 'reverses_id');
    }

    public function isCancelled(): bool
    {
        return $this->reversal()->exists();
    }

    /** Filtre : uniquement les opérations qui n'ont pas été annulées. */
    public function scopeNotCancelled(Builder $query): void
    {
        $query->whereDoesntHave('reversal');
    }
}
