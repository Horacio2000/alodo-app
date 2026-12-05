<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;

/**
 * Écrit une ligne dans le journal des actions (F-20).
 * Exemple : AuditLogger::record('mutuelle.updated', $user, details: ['mutuelle_id' => 3]);
 */
class AuditLogger
{
    public static function record(string $action, ?User $user, ?int $groupId = null, array $details = []): AuditLog
    {
        return AuditLog::create([
            'action' => $action,
            'user_id' => $user?->id,
            'group_id' => $groupId,
            'details' => $details ?: null,
        ]);
    }
}
