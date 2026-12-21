<?php

namespace App\Models;

use App\Enums\OperationType;
use App\Enums\Role;
use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Adhésion d'une personne à un groupe, avec son rôle dans CE groupe (RM-18). */
#[Fillable(['group_id', 'user_id', 'role', 'shares', 'active', 'joined_on', 'access_token'])]
#[Hidden(['access_token'])]
class Membership extends Model
{
    /** @use HasFactory<MembershipFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'shares' => 'integer',
            'active' => 'boolean',
            'joined_on' => 'immutable_date', // QA-07 : null = membre depuis le début
        ];
    }

    protected static function booted(): void
    {
        // Un rôle ajouté, changé ou retiré : on oublie les rôles gardés pour cette requête (User::roleIn).
        $forget = fn () => request()->attributes->remove(User::ROLES_CACHE);
        static::saved($forget);
        static::deleted($forget);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }

    public function turns(): HasMany
    {
        return $this->hasMany(Turn::class);
    }

    /** Cotisations non annulées : la base de calcul du solde (RM-04). */
    public function validContributions(): HasMany
    {
        return $this->operations()->where('type', OperationType::Cotisation)->notCancelled();
    }

    /** Tout ce que le membre a payé pour ses échéances : cotisations et suppléments de commission, non annulés. */
    public function validPayments(): HasMany
    {
        return $this->operations()->whereIn('type', OperationType::payments())->notCancelled();
    }

    /** RM-01 : ce que doit ce membre à chaque période = montant x nombre de mains. */
    public function amountPerPeriod(): int
    {
        return $this->group->amount_fcfa * $this->shares;
    }
}
