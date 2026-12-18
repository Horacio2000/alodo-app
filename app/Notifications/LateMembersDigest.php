<?php

namespace App\Notifications;

use App\Models\Group;
use App\Support\Fcfa;

/** Résumé du matin pour le président et le trésorier : qui est en retard, avec un lien vers les rappels. */
class LateMembersDigest extends AlodoNotification
{
    public function __construct(public Group $group, public int $lateCount, public int $totalFcfa) {}

    public function title(): string
    {
        return $this->group->name.' : '.$this->lateCount.' membre'.($this->lateCount > 1 ? 's' : '').' en retard';
    }

    public function body(): string
    {
        return Fcfa::format($this->totalFcfa).' à récupérer. Les rappels WhatsApp sont prêts.';
    }

    public function url(): string
    {
        return route('reminders.index', $this->group);
    }
}
