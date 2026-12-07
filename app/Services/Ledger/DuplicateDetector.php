<?php

namespace App\Services\Ledger;

use App\Enums\OperationType;
use App\Models\Operation;

/**
 * Doublons probables (specs, section 7, « Conflits »).
 *
 * Deux téléphones hors ligne peuvent enregistrer la même cotisation. On ne refuse rien
 * (on risquerait de perdre un vrai paiement) : on accepte les deux et on les SIGNALE.
 * Le trésorier vérifie et annule celle qui est en trop.
 *
 * Doublon probable = une autre cotisation valide du même membre, le même jour, du même montant total.
 */
class DuplicateDetector
{
    public function isProbableDuplicate(Operation $operation): bool
    {
        if ($operation->type !== OperationType::Cotisation) {
            return false;
        }

        $total = $this->total($operation);

        return Operation::where('membership_id', $operation->membership_id)
            ->where('type', OperationType::Cotisation)
            ->where('id', '!=', $operation->id)
            ->whereDate('paid_on', $operation->paid_on->toDateString())
            ->notCancelled()
            ->get()
            ->contains(fn (Operation $other) => $this->total($other) === $total);
    }

    /**
     * Les ids des cotisations qui ont un doublon probable, dans une liste déjà chargée
     * (avec leurs opérations liées), pour l'historique d'un membre.
     *
     * @param  iterable<Operation>  $operations
     * @return list<int>
     */
    public function flag(iterable $operations): array
    {
        $seen = [];
        foreach ($operations as $op) {
            if ($op->type !== OperationType::Cotisation || $op->reversal) {
                continue;
            }
            $total = $op->amount_fcfa + $op->related->whereNull('reversal')->sum('amount_fcfa');
            $seen[$op->paid_on->toDateString().'|'.$total][] = $op->id;
        }

        $flagged = [];
        foreach ($seen as $ids) {
            if (count($ids) > 1) {
                array_push($flagged, ...$ids);
            }
        }

        return $flagged;
    }

    /** Montant total encaissé : cotisation + supplément + part pénalité, hors parties annulées. */
    private function total(Operation $operation): int
    {
        return $operation->amount_fcfa + (int) $operation->related()->notCancelled()->sum('amount_fcfa');
    }
}
