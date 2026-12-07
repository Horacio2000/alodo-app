<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une ligne du journal des actions (F-20). Ce journal ne se modifie pas. */
#[Fillable(['group_id', 'user_id', 'action', 'details'])]
class AuditLog extends Model
{
    // Une ligne du journal n'est jamais modifiée : pas de colonne updated_at.
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** L'auteur de l'action (vide quand c'est le système, ex. le calcul de nuit des pénalités). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
