<?php

namespace App\Services\Notifications;

use App\Enums\Role;
use App\Models\Group;
use App\Notifications\LateMembersDigest;
use App\Notifications\SubscriptionEndingSoon;
use App\Services\Ledger\MemberLedger;
use App\Services\Subscriptions\SubscriptionService;

/**
 * Les notifications du matin (lot 11), lancées chaque jour par « php artisan alodo:notifications ».
 *
 * - Résumé des retards pour le président et le trésorier de chaque groupe (s'il y a des retards).
 * - Alerte de fin d'abonnement pour le président, 7, 3 et 1 jour(s) avant, puis le dernier jour.
 *
 * Tout passe par la cloche de l'app et par les notifications push : 0 FCFA, sans limite.
 */
class DailyNotifications
{
    /** Jours restants qui déclenchent l'alerte d'abonnement (une seule fois chacun). */
    private const SUBSCRIPTION_ALERT_DAYS = [7, 3, 1, 0];

    public function __construct(
        private MemberLedger $ledger,
        private SubscriptionService $subscriptions,
    ) {}

    /** @return int nombre de notifications envoyées */
    public function send(): int
    {
        $sent = 0;

        Group::query()
            ->whereHas('activeMemberships', fn ($q) => $q->whereIn('role', [Role::President, Role::Tresorier]))
            ->with(['activeMemberships.user'])
            ->chunkById(100, function ($groups) use (&$sent) {
                foreach ($groups as $group) {
                    $sent += $this->lateMembers($group) + $this->subscriptionEnding($group);
                }
            });

        return $sent;
    }

    private function lateMembers(Group $group): int
    {
        $late = $this->ledger->balances($group->activeMemberships->each->setRelation('group', $group))
            ->filter(fn ($balance) => $balance->hasDebt());

        if ($late->isEmpty()) {
            return 0;
        }

        $managers = $group->activeMemberships
            ->filter(fn ($m) => in_array($m->role, [Role::President, Role::Tresorier], true))
            ->pluck('user')
            ->unique('id');

        $notification = new LateMembersDigest($group, $late->count(), (int) $late->sum(fn ($b) => $b->owed()));
        foreach ($managers as $user) {
            $user->notify($notification);
        }

        return $managers->count();
    }

    private function subscriptionEnding(Group $group): int
    {
        $status = $this->subscriptions->status($group);
        if (! in_array($status['daysLeft'], self::SUBSCRIPTION_ALERT_DAYS, true)) {
            return 0;
        }

        $president = $group->activeMemberships->first(fn ($m) => $m->role === Role::President)?->user;
        $president?->notify(new SubscriptionEndingSoon($group, $status['daysLeft']));

        return $president ? 1 : 0;
    }
}
