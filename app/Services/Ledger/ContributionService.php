<?php

namespace App\Services\Ledger;

use App\Enums\OperationType;
use App\Enums\PaymentMethod;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Enregistrement des cotisations (F-09, F-10) et annulations (F-11).
 * On n'écrit qu'en AJOUTANT des lignes au journal ; jamais de modification ni de suppression.
 */
class ContributionService
{
    public function __construct(private MemberLedger $ledger) {}

    /**
     * Enregistre un paiement : complet, partiel ou avance, c'est le même geste (RM-02).
     * Le calcul du solde fait ensuite la différence tout seul.
     *
     * Si le même $clientUuid arrive deux fois (double clic, ou plus tard synchronisation hors ligne),
     * on renvoie l'opération existante au lieu d'en créer une seconde (NF-06).
     */
    public function record(
        Membership $membership,
        int $amount,
        PaymentMethod $method,
        string $paidOn,
        User $actor,
        ?string $clientUuid = null,
    ): Operation {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Le montant doit être un entier positif.'); // RM-03
        }
        if (! $membership->active) {
            throw new InvalidArgumentException('Ce membre est désactivé.');
        }

        $clientUuid ??= (string) Str::uuid();

        if ($existing = Operation::firstWhere('client_uuid', $clientUuid)) {
            return $existing;
        }

        return DB::transaction(function () use ($membership, $amount, $method, $paidOn, $actor, $clientUuid) {
            $balance = $this->ledger->balance($membership);

            $operation = Operation::create([
                'group_id' => $membership->group_id,
                'membership_id' => $membership->id,
                'type' => OperationType::Cotisation,
                'amount_fcfa' => $amount,
                'paid_on' => $paidOn,
                // Première échéance concernée : la plus ancienne pas encore réglée (RM-02).
                'period_due_on' => $balance->nextUnpaidDueOn,
                'method' => $method,
                'client_uuid' => $clientUuid,
                'created_by' => $actor->id,
            ]);

            AuditLogger::record('operation.cotisation', $actor, $membership->group_id, [
                'operation_id' => $operation->id,
                'membership_id' => $membership->id,
                'amount_fcfa' => $amount,
            ]);

            return $operation;
        });
    }

    /**
     * Annule une cotisation (F-11, RM-04) : on crée une ligne "annulation" liée à l'originale.
     * L'erreur ET sa correction restent visibles dans l'historique.
     */
    public function cancel(Operation $operation, string $reason, User $actor): Operation
    {
        if ($operation->type !== OperationType::Cotisation) {
            throw new InvalidArgumentException('Seule une cotisation peut être annulée ici.');
        }
        if ($operation->isCancelled()) {
            throw new InvalidArgumentException('Cette opération est déjà annulée.');
        }
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Le motif est obligatoire.');
        }

        return DB::transaction(function () use ($operation, $reason, $actor) {
            $reversal = Operation::create([
                'group_id' => $operation->group_id,
                'membership_id' => $operation->membership_id,
                'type' => OperationType::Annulation,
                'amount_fcfa' => $operation->amount_fcfa,
                'paid_on' => now()->toDateString(),
                'reverses_id' => $operation->id,
                'note' => $reason,
                'client_uuid' => (string) Str::uuid(),
                'created_by' => $actor->id,
            ]);

            AuditLogger::record('operation.annulation', $actor, $operation->group_id, [
                'operation_id' => $operation->id,
                'annulation_id' => $reversal->id,
                'motif' => $reason,
            ]);

            return $reversal;
        });
    }
}
