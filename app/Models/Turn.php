<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un tour : à telle date, telle main reçoit la cagnotte. */
#[Fillable(['cycle_id', 'membership_id', 'position', 'due_on', 'paid_out_at'])]
class Turn extends Model
{
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'due_on' => 'date',
            'paid_out_at' => 'datetime',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }
}
