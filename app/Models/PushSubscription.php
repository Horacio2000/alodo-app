<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un appareil qui a accepté les notifications (lot 11, PWA).
 * Le navigateur nous donne une adresse (endpoint) et deux clés pour chiffrer les messages :
 * même le service de Google ou d'Apple qui transporte la notification ne peut pas la lire.
 */
#[Fillable(['user_id', 'endpoint', 'public_key', 'auth_token'])]
class PushSubscription extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
