<?php

namespace App\Services\Subscriptions;

use App\Models\Group;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Payments\PaymentGateway;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * L'abonnement d'un groupe à Alodo (F-21, RM-21).
 *
 * Parcours : le président choisit une durée → une ligne « en_attente » est créée avec une référence
 * unique → il paie chez l'agrégateur → au retour, on vérifie le statut AUPRÈS DE L'AGRÉGATEUR
 * (jamais en croyant la page) → la ligne passe à « payee » et reçoit ses dates.
 */
class SubscriptionService
{
    public function __construct(private PaymentGateway $gateway) {}

    public function monthlyPrice(): int
    {
        return (int) config('alodo.subscription.monthly_fcfa');
    }

    /** L'abonnement en cours aujourd'hui, ou null (groupe en offre gratuite ou abonnement expiré). */
    public function current(Group $group): ?Subscription
    {
        return $group->subscriptions()
            ->where('status', Subscription::PAID)
            ->whereDate('starts_on', '<=', today())
            ->whereDate('ends_on', '>=', today())
            ->latest('ends_on')
            ->first();
    }

    /** Le dernier jour couvert, en comptant les mois déjà payés d'avance. */
    public function paidUntil(Group $group): ?CarbonImmutable
    {
        $date = $group->subscriptions()->where('status', Subscription::PAID)->max('ends_on');

        return $date ? CarbonImmutable::parse($date) : null;
    }

    /**
     * Où en est le groupe :
     * - "gratuit" : jamais abonné ;
     * - "actif" : abonné, plus de N jours restants ;
     * - "bientot" : il reste N jours ou moins (alerte au président, F-21) ;
     * - "expire" : l'abonnement est fini.
     *
     * @return array{state: string, endsOn: ?CarbonImmutable, daysLeft: ?int}
     */
    public function status(Group $group): array
    {
        $until = $this->paidUntil($group);
        if ($until === null) {
            return ['state' => 'gratuit', 'endsOn' => null, 'daysLeft' => null];
        }

        $daysLeft = (int) today()->diffInDays($until, false);
        $state = match (true) {
            $daysLeft < 0 => 'expire',
            $daysLeft <= (int) config('alodo.subscription.alert_days') => 'bientot',
            default => 'actif',
        };

        return ['state' => $state, 'endsOn' => $until, 'daysLeft' => $daysLeft];
    }

    /** Offre gratuite : le groupe peut-il encore accueillir un membre actif ? */
    public function canAddMember(Group $group): bool
    {
        $limit = config('alodo.subscription.free_max_members');

        return $limit === null
            || $this->current($group) !== null
            || $group->activeMemberships()->count() < $limit;
    }

    /** @return string l'adresse où le payeur confirme le paiement */
    public function start(Group $group, int $months, string $phone, User $actor): string
    {
        if (! in_array($months, config('alodo.subscription.durations'), true)) {
            throw new InvalidArgumentException('Durée non proposée.');
        }

        $subscription = Subscription::create([
            'group_id' => $group->id,
            'months' => $months,
            'amount_fcfa' => $months * $this->monthlyPrice(),
            'phone' => $phone,
            'status' => Subscription::PENDING,
            'reference' => 'ABO-'.Str::upper(Str::random(16)),
            'provider' => $this->gateway->name(),
            'created_by' => $actor->id,
        ]);

        return $this->gateway->createTransaction($subscription->reference, $subscription->amount_fcfa, $phone);
    }

    /**
     * Au retour du paiement (page de retour ou webhook). Appeler deux fois ne fait rien de plus :
     * c'est « idempotent », comme le client_uuid des cotisations.
     */
    public function confirm(string $reference): Subscription
    {
        return DB::transaction(function () use ($reference) {
            $subscription = Subscription::where('reference', $reference)->lockForUpdate()->firstOrFail();
            if ($subscription->status !== Subscription::PENDING) {
                return $subscription;
            }

            $status = $this->gateway->fetchStatus($reference);
            if ($status === 'declined') {
                $subscription->update(['status' => Subscription::FAILED]);

                return $subscription;
            }
            if ($status !== 'approved') {
                return $subscription; // toujours en attente : on revérifiera
            }

            // Payer avant la fin prolonge l'abonnement : les nouveaux mois commencent après les anciens.
            $group = $subscription->group;
            $until = $this->paidUntil($group);
            $starts = $until !== null && $until->gte(today()) ? $until->addDay() : CarbonImmutable::today();

            $subscription->update([
                'status' => Subscription::PAID,
                'starts_on' => $starts,
                'ends_on' => $starts->addMonthsNoOverflow($subscription->months)->subDay(),
                'paid_at' => now(),
            ]);

            AuditLogger::record('subscription.paid', $subscription->author, $group->id, [
                'subscription_id' => $subscription->id,
                'amount_fcfa' => $subscription->amount_fcfa,
                'motif' => $subscription->months.' mois, jusqu\'au '.$subscription->ends_on->format('d/m/Y'),
            ]);

            return $subscription;
        });
    }
}
