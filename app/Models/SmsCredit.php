<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un pack de SMS acheté par un groupe (lot 11), payé en Mobile Money puis ajouté par l'administrateur. */
#[Fillable(['group_id', 'credits', 'amount_fcfa', 'reference', 'note', 'created_by'])]
class SmsCredit extends Model
{
    protected function casts(): array
    {
        return ['credits' => 'integer', 'amount_fcfa' => 'integer'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
