<?php

namespace App\Models;

use App\Enums\Frequency;
use App\Enums\GroupType;
use App\Enums\Role;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Une tontine ou une association. */
#[Fillable(['mutuelle_id', 'name', 'type', 'amount_fcfa', 'frequency', 'starts_on', 'rules', 'plan'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    /**
     * Les "casts" transforment les valeurs lues en base :
     * 'type' devient un GroupType, 'rules' (JSON) devient un tableau PHP, etc.
     */
    protected function casts(): array
    {
        return [
            'type' => GroupType::class,
            'frequency' => Frequency::class,
            'amount_fcfa' => 'integer',
            'starts_on' => 'date',
            'rules' => 'array',
        ];
    }

    public function mutuelle(): BelongsTo
    {
        return $this->belongsTo(Mutuelle::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->memberships()->where('active', true);
    }

    public function cycles(): HasMany
    {
        return $this->hasMany(Cycle::class)->orderBy('number');
    }

    /** Le cycle en cours (non clôturé), ou null si les tours n'ont pas encore été tirés. */
    public function currentCycle(): ?Cycle
    {
        return $this->cycles()->whereNull('closed_at')->latest('number')->first();
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }

    /** L'adhésion du président du groupe (il y en a une seule à la création). */
    public function president(): ?User
    {
        return $this->memberships()
            ->where('role', Role::President)
            ->where('active', true)
            ->with('user')
            ->first()?->user;
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function rule(string $key, mixed $default = null): mixed
    {
        return data_get($this->rules, $key, $default);
    }
}
