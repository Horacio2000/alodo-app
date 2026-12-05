<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un cycle complet d'une tontine rotative : chaque main reçoit un tour (RM-05). */
#[Fillable(['group_id', 'number', 'starts_on', 'ends_on', 'closed_at'])]
class Cycle extends Model
{
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function turns(): HasMany
    {
        return $this->hasMany(Turn::class)->orderBy('position');
    }
}
