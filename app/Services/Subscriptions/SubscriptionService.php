<?php

namespace App\Services\Subscriptions;

use App\Models\Group;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Payments\FedaPayGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SimulationGateway;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

/**
 * L'abonnement d'un groupe à Alodo (F-21, RM-21).
 *
 * Deux façons d'activer un abonnement :
 * - en ligne : le président choisit une durée → une ligne « en_attente » est créée avec une référence
 *   unique → il paie chez l'agrégateur → on vérifie le statut AUPRÈS DE L'AGRÉGATEUR (jamais en croyant
 *   la page de retour) → la ligne passe à « payee » et reçoit ses dates ;
 * - à la main (lot 9) : l'administrateur active ou désactive l'abonnement depuis /admin.
 */
class SubscriptionService
{
    public function monthlyPrice(): int
    {
        return (int) config('alodo.subscription.monthly_fcfa');
    }

    /**
     * Le président peut-il payer en ligne ? Non si PAYMENT_GATEWAY=manuel :
     * l'administrateur active alors les abonnements à la main (pendant le pilote, par exemple).
     */
    public function onlinePaymentEnabled(): bool
    {
        return config('alodo.subscription.gateway') !== 'manuel';
    }

    /** L'agrégateur à utiliser : celui de .env, ou celui qui a servi pour un paiement déjà commencé. */
    public function gateway(?string $name = null): PaymentGateway
    {
        $name ??= config('alodo.subscription.gateway');

        return match ($name) {
            'fedapay' => app(FedaPayGateway::class),
            'simulation' => app(SimulationGateway::class),
            default => throw new LogicException("Paiement en ligne indisponible (agrégateur « {$name} »)."),
        };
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

    /** Le dernier jour couvert, en comptant les mois déjà payés d'avance. Les abonnements désactivés ne comptent pas. */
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
        $gateway = $this->gateway();

        $subscription = Subscription::create([
            'group_id' => $group->id,
            'months' => $months,
            'amount_fcfa' => $months * $this->monthlyPrice(),
            'phone' => $phone,
            'status' => Subscription::PENDING,
            'reference' => 'ABO-'.Str::upper(Str::random(16)),
            'provider' => $gateway->name(),
            'created_by' => $actor->id,
        ]);

        try {
            $checkout = $gateway->createTransaction($subscription);
        } catch (\Throwable $e) {
            // L'agrégateur n'a pas répondu : la ligne ne restera pas « en attente » pour rien.
            $subscription->update(['status' => Subscription::FAILED]);

            throw $e;
        }
        // On garde l'identifiant FedaPay : c'est avec lui qu'on revérifiera le statut.
        $subscription->update(['provider_transaction_id' => $checkout->transactionId]);

        return $checkout->url;
    }

    /**
     * Au retour du paiement (page de retour ou webhook). Appeler deux fois ne fait rien de plus :
     * c'est « idempotent », comme le client_uuid des cotisations.
     *
     * Une ligne « echouee » peut encore devenir « payee » : chez FedaPay, un paiement refusé
     * peut être retenté sur la même page, et le webhook arrive parfois après la page de retour.
     */
    public function confirm(string $reference): Subscription
    {
        return DB::transaction(function () use ($reference) {
            $subscription = Subscription::where('reference', $reference)->lockForUpdate()->firstOrFail();
            if (! in_array($subscription->status, [Subscription::PENDING, Subscription::FAILED], true)) {
                return $subscription;
            }

            $status = $this->gateway($subscription->provider)->fetchStatus($subscription);
            if ($status === 'declined') {
                $subscription->update(['status' => Subscription::FAILED]);

                return $subscription;
            }
            if ($status !== 'approved') {
                return $subscription; // toujours en attente : on revérifiera
            }

            $this->activate($subscription);

            AuditLogger::record('subscription.paid', $subscription->author, $subscription->group_id, [
                'subscription_id' => $subscription->id,
                'amount_fcfa' => $subscription->amount_fcfa,
                'motif' => $subscription->months.' mois, jusqu\'au '.$subscription->ends_on->format('d/m/Y'),
            ]);

            return $subscription;
        });
    }

    /**
     * Lot 9 : l'administrateur active un abonnement à la main (payé en espèces, offert pour le pilote…).
     * Les mois s'ajoutent après l'abonnement en cours, exactement comme un paiement en ligne.
     */
    public function activateManually(Group $group, int $months, int $amountFcfa, string $note, User $admin): Subscription
    {
        if ($months < 1 || $months > 24) {
            throw new InvalidArgumentException('Choisissez entre 1 et 24 mois.');
        }

        return DB::transaction(function () use ($group, $months, $amountFcfa, $note, $admin) {
            // Verrou sur le groupe : deux activations en même temps ne calculent pas les mêmes dates.
            Group::whereKey($group->id)->lockForUpdate()->first();

            $subscription = Subscription::create([
                'group_id' => $group->id,
                'months' => $months,
                'amount_fcfa' => $amountFcfa,
                'phone' => '',
                'status' => Subscription::PENDING,
                'reference' => 'MAN-'.Str::upper(Str::random(16)),
                'provider' => Subscription::MANUAL,
                'note' => trim($note) ?: null,
                'created_by' => $admin->id,
            ]);
            $this->activate($subscription);

            AuditLogger::record('subscription.activated', $admin, $group->id, [
                'subscription_id' => $subscription->id,
                'amount_fcfa' => $amountFcfa,
                'motif' => $months.' mois, jusqu\'au '.$subscription->ends_on->format('d/m/Y').($subscription->note ? ' · '.$subscription->note : ''),
            ]);

            return $subscription;
        });
    }

    /**
     * Lot 9 : l'administrateur désactive l'abonnement du groupe (paiement contesté, erreur…).
     * Les lignes en cours ou à venir passent à « annulee » ; rien n'est supprimé.
     *
     * @return int le nombre de lignes désactivées
     */
    public function deactivate(Group $group, string $reason, User $admin): int
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Le motif est obligatoire.');
        }

        return DB::transaction(function () use ($group, $reason, $admin) {
            $rows = $group->subscriptions()
                ->where('status', Subscription::PAID)
                ->whereDate('ends_on', '>=', today())
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                throw new InvalidArgumentException('Ce groupe n\'a pas d\'abonnement en cours.');
            }

            foreach ($rows as $subscription) {
                $subscription->update([
                    'status' => Subscription::CANCELLED,
                    'cancelled_at' => now(),
                    'cancelled_by' => $admin->id,
                    'cancellation_reason' => trim($reason),
                ]);
            }

            AuditLogger::record('subscription.deactivated', $admin, $group->id, [
                'motif' => trim($reason),
            ]);

            return $rows->count();
        });
    }

    /** Donne ses dates à un abonnement : il commence le lendemain de l'abonnement en cours, ou aujourd'hui. */
    private function activate(Subscription $subscription): void
    {
        $until = $this->paidUntil($subscription->group);
        $starts = $until !== null && $until->gte(today()) ? $until->addDay() : CarbonImmutable::today();

        $subscription->update([
            'status' => Subscription::PAID,
            'starts_on' => $starts,
            'ends_on' => $starts->addMonthsNoOverflow($subscription->months)->subDay(),
            'paid_at' => now(),
        ]);
    }
}
