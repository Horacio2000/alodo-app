<?php

namespace App\Events;

use App\Models\Group;
use App\Models\RuleChange;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * La commission d'un groupe vient de changer (RM-27).
 * Aujourd'hui : le bandeau dans l'espace membre et le message WhatsApp prêt à envoyer
 * se basent sur l'historique. Plus tard, un « listener » pourra envoyer une notification
 * (WhatsApp Business, notifications) en écoutant cet événement, sans toucher au reste du code.
 */
class CommissionChanged
{
    use Dispatchable;

    public function __construct(public Group $group, public RuleChange $change) {}
}
