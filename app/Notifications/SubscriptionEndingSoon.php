<?php

namespace App\Notifications;

use App\Models\Group;

/** L'abonnement d'un groupe se termine bientôt (F-21 : alerte au président). */
class SubscriptionEndingSoon extends AlodoNotification
{
    public function __construct(public Group $group, public int $daysLeft) {}

    public function title(): string
    {
        return 'Abonnement de '.$this->group->name;
    }

    public function body(): string
    {
        return $this->daysLeft === 0
            ? 'Il se termine aujourd\'hui. Renouvelez-le pour garder les SMS et les fonctions payantes.'
            : 'Il se termine dans '.$this->daysLeft.' jour'.($this->daysLeft > 1 ? 's' : '').'.';
    }

    public function url(): string
    {
        return route('subscription.show', $this->group);
    }
}
