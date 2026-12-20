<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Un code de connexion envoyé par WhatsApp ou e-mail. Seule son empreinte (hash) est stockée. */
#[Fillable(['phone', 'channel', 'code_hash', 'link_token_hash', 'attempts', 'expires_at', 'consumed_at'])]
class OtpCode extends Model
{
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
