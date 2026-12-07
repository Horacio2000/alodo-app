<?php

namespace App\Services\Turns;

use App\Enums\OperationType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\Turn;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Commission\CommissionBreakdown;
use App\Services\Commission\CommissionRule;
use App\Services\Commission\CommissionSchedule;
use App\Services\Ledger\ContributionService;
use App\Services\Ledger\MemberLedger;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Versement de la cagnotte au bénéficiaire du tour (F-13, RM-06) et passage au tour suivant.
 *
 * Tout se fait dans UNE transaction : le versement, la commission et le tour marqué « versé ».
 * Si une étape échoue, rien n'est enregistré (pas de demi-versement).
 */
class PayoutService
{
    public function __construct(
        private CommissionSchedule $commissions,
        private MemberLedger $ledger,
        private ContributionService $contributions,
    ) {}

    /** RM-09 : le groupe a-t-il choisi la retenue automatique quand le bénéficiaire est en retard ? */
    public function withholdsArrears(Group $group): bool
    {
        return (bool) $group->rule('withhold_arrears', false);
    }

    /**
     * RM-09 : ce qu'on retient sur la cagnotte pour régler le retard du bénéficiaire
     * (cotisations en retard + pénalités dues). Jamais plus que ce qu'il devait recevoir.
     * 0 si le groupe a choisi le versement intégral, ou si le membre est à jour.
     */
    public function withholding(Turn $turn, ?CommissionBreakdown $breakdown = null): int
    {
        $membership = $turn->membership;
        if (! $this->withholdsArrears($turn->cycle->group) || ! $membership->active) {
            return 0;
        }
        $breakdown ??= $this->preview($turn);

        return min($this->ledger->balance($membership)->owed(), $breakdown->net);
    }

    /** Le tour à verser maintenant : le premier du cycle pas encore versé. */
    public function nextTurn(Group $group): ?Turn
    {
        return $group->currentCycle()?->turns()->whereNull('paid_out_at')->orderBy('position')->with('membership.user')->first();
    }

    public function ruleFor(Turn $turn): CommissionRule
    {
        return $this->commissions->ruleFor($turn->cycle->group, $turn->cycle->number, $turn->position);
    }

    /**
     * Ce que le tour va donner : cagnotte brute, commission, montant net (RM-06, RM-23, RM-24).
     * Quand les membres paient la commission, elle vaut ce qu'ils ont VRAIMENT versé comme supplément
     * pour ce tour (specs 4.6) : le bénéficiaire reçoit la cagnotte entière.
     */
    public function preview(Turn $turn): CommissionBreakdown
    {
        $group = $turn->cycle->group;
        $rule = $this->ruleFor($turn);
        $breakdown = $rule->breakdown($group->amount_fcfa, $turn->cycle->turns()->count());

        if ($rule->paidByMembers()) {
            $collected = (int) Operation::where('turn_id', $turn->id)
                ->where('type', OperationType::SupplementCommission)
                ->notCancelled()
                ->sum('amount_fcfa');

            return new CommissionBreakdown($breakdown->gross, $collected, $breakdown->gross, $breakdown->supplementPerShare);
        }

        return $breakdown;
    }

    /** @return Operation l'opération de versement (pour le reçu) */
    public function payOut(Turn $turn, PaymentMethod $method, string $paidOn, User $actor): Operation
    {
        return DB::transaction(function () use ($turn, $method, $paidOn, $actor) {
            // lockForUpdate : si deux personnes cliquent en même temps, la seconde attend
            // la fin de la première, puis voit que le tour est déjà versé.
            $turn = Turn::whereKey($turn->id)->lockForUpdate()->firstOrFail();
            $group = $turn->cycle->group;

            if ($turn->paid_out_at !== null) {
                throw new DomainException('La cagnotte de ce tour a déjà été versée.');
            }
            if ($this->nextTurn($group)?->id !== $turn->id) {
                throw new DomainException('Les tours se versent dans l\'ordre : versez d\'abord le tour précédent.');
            }

            $rule = $this->ruleFor($turn);
            $breakdown = $this->preview($turn);
            $withheld = $this->withholding($turn, $breakdown);

            $payout = Operation::create([
                'group_id' => $group->id,
                'membership_id' => $turn->membership_id, // RM-22 : le bénéficiaire est un membre du groupe
                'turn_id' => $turn->id,
                'type' => OperationType::Versement,
                // RM-09 : le bénéficiaire reçoit la cagnotte nette MOINS la retenue (peut valoir 0).
                'amount_fcfa' => $breakdown->net - $withheld,
                'paid_on' => $paidOn,
                'method' => $method,
                'note' => "Tour {$turn->position}",
                'client_uuid' => (string) Str::uuid(),
                'created_by' => $actor->id,
            ]);

            if ($breakdown->commission > 0) {
                Operation::create([
                    'group_id' => $group->id,
                    'membership_id' => $this->commissionReceiver($group, $rule)->id,
                    'turn_id' => $turn->id,
                    'type' => OperationType::Commission,
                    'amount_fcfa' => $breakdown->commission,
                    'paid_on' => $paidOn,
                    'related_id' => $payout->id,
                    'note' => 'Commission ('.$rule->shortLabel().')',
                    'client_uuid' => (string) Str::uuid(),
                    'created_by' => $actor->id,
                ]);
            }

            // RM-09 : la retenue devient un paiement du bénéficiaire, enregistré comme n'importe quelle
            // cotisation. Le même service règle donc d'abord le retard, puis les pénalités (F-12).
            if ($withheld > 0) {
                $this->contributions->record(
                    $turn->membership,
                    $withheld,
                    $method,
                    $paidOn,
                    $actor,
                    note: "Retenue sur la cagnotte du tour {$turn->position}",
                    relatedId: $payout->id,
                );
            }

            // Le tour est versé : le suivant devient automatiquement le tour en cours.
            $turn->update(['paid_out_at' => now()]);

            AuditLogger::record('turn.paid_out', $actor, $group->id, [
                'turn_id' => $turn->id,
                'position' => $turn->position,
                'gross' => $breakdown->gross,
                'commission' => $breakdown->commission,
                'net' => $breakdown->net,
                'retenue_fcfa' => $withheld,
            ]);

            return $payout;
        });
    }

    /** RM-28 : la commission va au responsable choisi ; à défaut, au président. */
    private function commissionReceiver(Group $group, CommissionRule $rule): Membership
    {
        $receiver = $group->activeMemberships()
            ->whereKey($rule->beneficiaryMembershipId)
            ->whereIn('role', [Role::President, Role::Tresorier])
            ->first()
            ?? $group->activeMemberships()->where('role', Role::President)->first();

        if ($receiver === null) {
            throw new DomainException('Aucun responsable actif pour recevoir la commission.');
        }

        return $receiver;
    }
}
