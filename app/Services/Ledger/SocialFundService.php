<?php

namespace App\Services\Ledger;

use App\Enums\OperationType;
use App\Enums\PaymentMethod;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Fcfa;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * La caisse sociale (F-14, RM-14 à RM-16) : une réserve commune pour aider un membre
 * lors d'un événement (décès, mariage, naissance, maladie).
 * Son solde est calculé à partir du journal, comme tout le reste (RM-04).
 */
class SocialFundService
{
    /** RM-15 : les motifs de sortie possibles. */
    public const REASONS = [
        'deces' => 'Décès',
        'mariage' => 'Mariage',
        'naissance' => 'Naissance',
        'maladie' => 'Maladie',
        'autre' => 'Autre',
    ];

    public function enabled(Group $group): bool
    {
        return (bool) $group->rule('social_fund_enabled', false);
    }

    /** RM-13 : le groupe a-t-il choisi que les pénalités payées alimentent la caisse sociale ? */
    public function receivesPenalties(Group $group): bool
    {
        return (bool) $group->rule('penalties_to_social_fund', false);
    }

    /** Solde = entrées − sorties (+ pénalités payées si le groupe l'a choisi), hors opérations annulées. */
    public function balance(Group $group): int
    {
        $in = [OperationType::CaisseEntree];
        if ($this->receivesPenalties($group)) {
            $in[] = OperationType::PaiementPenalite;
        }

        $sum = fn (array $types) => (int) $group->operations()->whereIn('type', $types)->notCancelled()->sum('amount_fcfa');

        return $sum($in) - $sum([OperationType::CaisseSortie]);
    }

    /** Les mouvements de la caisse, du plus récent au plus ancien. */
    public function movements(Group $group)
    {
        $types = [OperationType::CaisseEntree, OperationType::CaisseSortie];
        if ($this->receivesPenalties($group)) {
            $types[] = OperationType::PaiementPenalite;
        }

        return $group->operations()->whereIn('type', $types)
            ->with(['membership.user', 'reversal', 'author'])
            ->latest('paid_on')->latest('id')->get();
    }

    /** RM-14 : la contribution fixe de chaque membre par période (0 = pas de contribution fixe). */
    public function contribution(Group $group): int
    {
        return (int) $group->rule('social_fund_fcfa', 0);
    }

    /**
     * La période en cours, au rythme du groupe : de la dernière échéance arrivée (comprise)
     * à la suivante (non comprise). Avant le début du groupe, c'est la première période.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function currentPeriod(Group $group, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $index = max(0, PeriodSchedule::dueCountAt($group->starts_on, $group->frequency, $today) - 1);

        return [
            PeriodSchedule::dueDate($group->starts_on, $group->frequency, $index),
            PeriodSchedule::dueDate($group->starts_on, $group->frequency, $index + 1),
        ];
    }

    /**
     * RM-14 : qui a déjà versé sa contribution pour la période en cours ?
     * On additionne les entrées non annulées du membre datées dans la période.
     *
     * @return Collection<int, array{membership: Membership, paid: int, done: bool}>
     */
    public function contributionStatus(Group $group, ?CarbonImmutable $today = null): Collection
    {
        [$from, $to] = $this->currentPeriod($group, $today);
        $expected = $this->contribution($group);

        $paid = $group->operations()
            ->where('type', OperationType::CaisseEntree)
            ->whereNotNull('membership_id')
            ->where('paid_on', '>=', $from->toDateString())
            ->where('paid_on', '<', $to->toDateString())
            ->notCancelled()
            ->selectRaw('membership_id, SUM(amount_fcfa) as total')
            ->groupBy('membership_id')
            ->pluck('total', 'membership_id');

        return $group->activeMemberships()->with('user')->get()
            ->sortBy('user.name')
            ->values()
            ->map(fn (Membership $m) => [
                'membership' => $m,
                'paid' => (int) ($paid[$m->id] ?? 0),
                'done' => $expected > 0 && (int) ($paid[$m->id] ?? 0) >= $expected,
            ]);
    }

    /**
     * RM-14 : encaisser d'un coup la contribution de plusieurs membres (une entrée par membre,
     * pour que chacun ait sa ligne dans le journal). Les membres déjà à jour sont ignorés.
     *
     * @param  list<int>  $membershipIds
     * @return int le nombre de contributions enregistrées
     */
    public function collectContributions(Group $group, array $membershipIds, PaymentMethod $method, string $paidOn, User $actor): int
    {
        $amount = $this->contribution($group);
        if ($amount <= 0) {
            throw new InvalidArgumentException("Fixez d'abord le montant de la contribution dans les règles du groupe.");
        }

        [$from] = $this->currentPeriod($group, CarbonImmutable::parse($paidOn));
        $todo = $this->contributionStatus($group, CarbonImmutable::parse($paidOn))
            ->filter(fn ($row) => ! $row['done'] && in_array($row['membership']->id, $membershipIds, true));

        if ($todo->isEmpty()) {
            throw new InvalidArgumentException("Cochez au moins un membre qui n'a pas encore contribué.");
        }

        DB::transaction(function () use ($group, $todo, $amount, $method, $paidOn, $from, $actor) {
            foreach ($todo as $row) {
                $this->deposit($group, $row['membership'], $amount, $method, $paidOn, 'Contribution période du '.$from->format('d/m/Y'), $actor);
            }
        });

        return $todo->count();
    }

    /** Une entrée : la contribution d'un membre (RM-14) ou un don, avec un motif. */
    public function deposit(Group $group, ?Membership $from, int $amount, PaymentMethod $method, string $paidOn, string $note, User $actor): Operation
    {
        $this->guard($group, $amount);

        return DB::transaction(function () use ($group, $from, $amount, $method, $paidOn, $note, $actor) {
            $operation = $this->create($group, $from, OperationType::CaisseEntree, $amount, $method, $paidOn, trim($note) ?: 'Contribution caisse sociale', $actor);
            AuditLogger::record('social_fund.deposit', $actor, $group->id, [
                'operation_id' => $operation->id,
                'membership_id' => $from?->id,
                'amount_fcfa' => $amount,
                'motif' => $operation->note,
            ]);

            return $operation;
        });
    }

    /**
     * Une sortie (RM-15) : motif ET bénéficiaire obligatoires.
     * RM-16 : jamais plus que le solde ; le message donne le solde disponible.
     */
    public function withdraw(Group $group, Membership $beneficiary, int $amount, string $reason, string $details, PaymentMethod $method, string $paidOn, User $actor): Operation
    {
        $this->guard($group, $amount);
        if (! array_key_exists($reason, self::REASONS)) {
            throw new InvalidArgumentException('Choisissez le motif de la sortie.');
        }
        if ($beneficiary->group_id !== $group->id) {
            throw new InvalidArgumentException('Le bénéficiaire doit être un membre du groupe.');
        }

        return DB::transaction(function () use ($group, $beneficiary, $amount, $reason, $details, $method, $paidOn, $actor) {
            // On verrouille la ligne du groupe : deux sorties en même temps ne peuvent pas
            // passer toutes les deux sous le solde (le second attend que le premier ait fini).
            Group::whereKey($group->id)->lockForUpdate()->first();

            $available = $this->balance($group);
            if ($amount > $available) {
                throw new InvalidArgumentException('Solde insuffisant : la caisse sociale contient '.Fcfa::format($available).'.');
            }

            $note = self::REASONS[$reason].(trim($details) !== '' ? ' : '.trim($details) : '');
            $operation = $this->create($group, $beneficiary, OperationType::CaisseSortie, $amount, $method, $paidOn, $note, $actor);
            AuditLogger::record('social_fund.withdrawal', $actor, $group->id, [
                'operation_id' => $operation->id,
                'membership_id' => $beneficiary->id,
                'amount_fcfa' => $amount,
                'motif' => $note,
            ]);

            return $operation;
        });
    }

    /** Annuler une erreur de saisie. Annuler une entrée ne doit pas rendre le solde négatif (RM-16). */
    public function cancel(Operation $operation, string $reason, User $actor): Operation
    {
        if (! in_array($operation->type, [OperationType::CaisseEntree, OperationType::CaisseSortie], true)) {
            throw new InvalidArgumentException('Cette opération n\'est pas un mouvement de caisse sociale.');
        }
        if ($operation->isCancelled()) {
            throw new InvalidArgumentException('Cette opération est déjà annulée.');
        }
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Le motif est obligatoire.');
        }

        return DB::transaction(function () use ($operation, $reason, $actor) {
            $group = Group::whereKey($operation->group_id)->lockForUpdate()->first();
            if ($operation->type === OperationType::CaisseEntree && $this->balance($group) < $operation->amount_fcfa) {
                throw new InvalidArgumentException('Impossible : la caisse deviendrait négative. Annulez d\'abord la sortie concernée.');
            }

            $reversal = Reversal::create($operation, trim($reason), $actor);
            AuditLogger::record('social_fund.cancelled', $actor, $operation->group_id, [
                'operation_id' => $operation->id,
                'amount_fcfa' => $operation->amount_fcfa,
                'motif' => trim($reason),
            ]);

            return $reversal;
        });
    }

    private function guard(Group $group, int $amount): void
    {
        if (! $this->enabled($group)) {
            throw new InvalidArgumentException('La caisse sociale n\'est pas activée pour ce groupe.');
        }
        if ($amount <= 0) {
            throw new InvalidArgumentException('Le montant doit être un entier positif.');
        }
    }

    private function create(Group $group, ?Membership $membership, OperationType $type, int $amount, PaymentMethod $method, string $paidOn, string $note, User $actor): Operation
    {
        return Operation::create([
            'group_id' => $group->id,
            'membership_id' => $membership?->id,
            'type' => $type,
            'amount_fcfa' => $amount,
            'paid_on' => $paidOn,
            'method' => $method,
            'note' => $note,
            'client_uuid' => (string) Str::uuid(),
            'created_by' => $actor->id,
        ]);
    }
}
