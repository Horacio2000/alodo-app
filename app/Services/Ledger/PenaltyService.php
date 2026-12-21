<?php

namespace App\Services\Ledger;

use App\Enums\GroupType;
use App\Enums\OperationType;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Fcfa;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Les pénalités de retard (F-12, RM-10 à RM-12).
 *
 * Une pénalité est une DETTE ajoutée au journal (type "penalite"). Elle est payée plus tard
 * par une partie d'une cotisation (type "paiement_penalite", voir ContributionService).
 */
class PenaltyService
{
    public function __construct(private MemberLedger $ledger) {}

    /** Le groupe a-t-il une pénalité prévue dans ses règles ? */
    public function enabled(Group $group): bool
    {
        return (int) $group->rule('penalty_fcfa', 0) > 0 || (int) $group->rule('penalty_percent', 0) > 0;
    }

    /**
     * RM-10 : montant fixe OU pourcentage de ce que doit le membre à chaque échéance,
     * au choix du groupe. Le pourcentage est arrondi au franc le plus proche.
     */
    public function amountFor(Membership $membership): int
    {
        $percent = (int) $membership->group->rule('penalty_percent', 0);
        if ($percent > 0) {
            return (int) round($membership->amountPerPeriod() * $percent / 100);
        }

        return (int) $membership->group->rule('penalty_fcfa', 0);
    }

    /**
     * Calcul de nuit (commande alodo:penalites). Pour chaque échéance dont le délai de grâce
     * est dépassé, si le membre ne l'avait pas réglée à la fin du délai : une pénalité.
     *
     * RM-11 : une seule pénalité par échéance en retard, jamais une par jour.
     * Si une pénalité a déjà existé pour cette échéance (même annulée), on n'en recrée pas :
     * sinon le calcul de la nuit suivante annulerait la décision du trésorier.
     *
     * @return int le nombre de pénalités créées
     */
    public function applyAutomatic(?CarbonInterface $today = null): int
    {
        $today = CarbonImmutable::parse($today ?? now())->startOfDay();
        $created = 0;

        foreach (Group::query()->lazyById() as $group) {
            if (! $this->enabled($group) || ! ($president = $group->president())) {
                continue;
            }

            foreach ($group->activeMemberships()->with('group')->get() as $membership) {
                $created += $this->applyForMember($membership, $today, $president);
            }
        }

        return $created;
    }

    private function applyForMember(Membership $membership, CarbonImmutable $today, User $president): int
    {
        $group = $membership->group;
        $grace = max(0, (int) $group->rule('grace_days', 0));

        // Les échéances dont le délai de grâce est entièrement passé (le dernier jour de grâce est hier ou avant).
        $lastGraceDay = $today->subDay();
        $count = PeriodSchedule::dueCountAt($group->starts_on, $group->frequency, $lastGraceDay->subDays($grace), $this->limit($group));
        if ($count === 0) {
            return 0;
        }

        $dates = PeriodSchedule::dueDates($group->starts_on, $group->frequency, $count);
        $amounts = $this->ledger->periodAmounts($membership, $count);
        $already = $membership->operations()->where('type', OperationType::Penalite)
            ->pluck('period_due_on')->map(fn ($d) => $d?->toDateString())->filter()->all();

        $created = 0;
        $cumulative = 0;
        foreach ($dates as $k => $dueOn) {
            // QA-07 : une échéance d'avant l'arrivée du membre est « à rattraper », jamais pénalisée.
            // Ses paiements comptent d'abord pour les échéances d'après son arrivée.
            if ($membership->joined_on !== null && $dueOn->lt($membership->joined_on)) {
                continue;
            }
            $cumulative += $amounts[$k];
            if (in_array($dueOn->toDateString(), $already, true)) {
                continue;
            }

            // Ce que le membre avait payé à la fin du délai de grâce suffisait-il pour cette échéance ?
            $graceEnd = $dueOn->addDays($grace);
            if ($this->ledger->paid($membership, until: $graceEnd) >= $cumulative) {
                continue;
            }

            $amount = $this->amountFor($membership);
            if ($amount <= 0) {
                continue;
            }

            $penalty = $this->create($membership, $amount, $dueOn, $president,
                'Pénalité automatique : échéance du '.$dueOn->format('d/m/Y').' non réglée après '.$grace.' jour(s) de grâce', $today);
            AuditLogger::record('penalty.applied', null, $group->id, [
                'operation_id' => $penalty->id,
                'membership_id' => $membership->id,
                'amount_fcfa' => $amount,
                'echeance' => $dueOn->toDateString(),
            ]);
            $created++;
        }

        return $created;
    }

    /** Ajout manuel par le trésorier (F-12), avec un motif. */
    public function add(Membership $membership, int $amount, string $reason, User $actor): Operation
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Le montant doit être un entier positif.');
        }
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Le motif est obligatoire.');
        }

        return DB::transaction(function () use ($membership, $amount, $reason, $actor) {
            $penalty = $this->create($membership, $amount, null, $actor, trim($reason));
            AuditLogger::record('penalty.added', $actor, $membership->group_id, [
                'operation_id' => $penalty->id,
                'membership_id' => $membership->id,
                'amount_fcfa' => $amount,
                'motif' => trim($reason),
            ]);

            return $penalty;
        });
    }

    /**
     * RM-12 : le trésorier annule une pénalité avec un motif ; l'annulation figure au journal.
     * Une pénalité déjà payée ne s'annule pas directement : il faudrait rendre l'argent.
     * On annule alors d'abord la cotisation qui l'a payée.
     */
    public function cancel(Operation $penalty, string $reason, User $actor): Operation
    {
        if ($penalty->type !== OperationType::Penalite) {
            throw new InvalidArgumentException('Cette opération n\'est pas une pénalité.');
        }
        if ($penalty->isCancelled()) {
            throw new InvalidArgumentException('Cette pénalité est déjà annulée.');
        }
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Le motif est obligatoire.');
        }
        if ($this->ledger->penaltyDue($penalty->membership) < $penalty->amount_fcfa) {
            throw new InvalidArgumentException('Cette pénalité est déjà payée : annulez d\'abord la cotisation qui l\'a réglée.');
        }

        return DB::transaction(function () use ($penalty, $reason, $actor) {
            $reversal = Reversal::create($penalty, trim($reason), $actor);
            AuditLogger::record('penalty.cancelled', $actor, $penalty->group_id, [
                'operation_id' => $penalty->id,
                'membership_id' => $penalty->membership_id,
                'amount_fcfa' => $penalty->amount_fcfa,
                'motif' => trim($reason),
            ]);

            return $reversal;
        });
    }

    /** Texte court pour la règle : « 500 F après 3 jour(s) » ou « 10 % après 3 jour(s) ». */
    public static function describe(Group $group): string
    {
        $percent = (int) $group->rule('penalty_percent', 0);
        $fixed = (int) $group->rule('penalty_fcfa', 0);
        if ($percent <= 0 && $fixed <= 0) {
            return 'Aucune';
        }

        $amount = $percent > 0 ? $percent.' % de l\'échéance' : Fcfa::format($fixed);

        return $amount.' après '.(int) $group->rule('grace_days', 0).' jour(s) de grâce';
    }

    private function create(Membership $membership, int $amount, ?CarbonInterface $dueOn, User $author, string $note, ?CarbonInterface $on = null): Operation
    {
        return Operation::create([
            'group_id' => $membership->group_id,
            'membership_id' => $membership->id,
            'type' => OperationType::Penalite,
            'amount_fcfa' => $amount,
            'paid_on' => ($on ?? now())->toDateString(),
            'period_due_on' => $dueOn?->toDateString(),
            'note' => $note,
            'client_uuid' => (string) Str::uuid(),
            'created_by' => $author->id,
        ]);
    }

    /** Tontine rotative : autant d'échéances que de tours dans le cycle. */
    private function limit(Group $group): ?int
    {
        if ($group->type !== GroupType::Rotative) {
            return null;
        }

        return $group->currentCycle()?->turns()->count() ?: null;
    }
}
