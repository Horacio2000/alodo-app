<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Une modification de règle (RM-20, RM-27). Comme le journal d'opérations, elle ne change plus. */
#[Fillable(['group_id', 'rule', 'old_rules', 'new_rules', 'effective_cycle', 'effective_turn', 'changed_by'])]
class RuleChange extends Model
{
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'old_rules' => 'array',
            'new_rules' => 'array',
            'effective_cycle' => 'integer',
            'effective_turn' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('L\'historique des règles ne se modifie pas.'));
        static::deleting(fn () => throw new LogicException('L\'historique des règles ne se supprime pas.'));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /** Pour comparer deux tours : (cycle 2, tour 1) vient après (cycle 1, tour 12). */
    public static function turnKey(int $cycle, int $turn): int
    {
        return $cycle * 100_000 + $turn;
    }

    public function effectiveKey(): int
    {
        return self::turnKey($this->effective_cycle, $this->effective_turn);
    }
}
