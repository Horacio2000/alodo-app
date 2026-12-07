<?php

namespace App\Services\Receipts;

use App\Enums\OperationType;
use App\Models\Operation;
use App\Services\Ledger\MemberLedger;
use App\Services\Turns\PayoutService;
use App\Support\Fcfa;

/**
 * Le texte des reçus (F-17, RM-26), au même endroit pour tout le monde :
 * l'écran du trésorier, le message WhatsApp et l'espace du membre affichent EXACTEMENT le même reçu.
 */
class ReceiptText
{
    public function __construct(private MemberLedger $ledger, private PayoutService $payouts) {}

    public function for(Operation $operation): string
    {
        return match ($operation->type) {
            OperationType::Cotisation => $this->contribution($operation),
            OperationType::Versement => $this->payout($operation),
            default => throw new \InvalidArgumentException('Pas de reçu pour ce type d\'opération.'),
        };
    }

    /** Reçu de cotisation : montant, échéances réglées, situation du membre. */
    public function contribution(Operation $operation): string
    {
        $group = $operation->membership->group;
        $name = $operation->membership->user->name;
        $supplement = $this->ledger->supplementOf($operation);
        $penalty = $this->ledger->penaltyPaidOf($operation);
        $allocation = $this->ledger->allocation($operation);

        $lines = [
            "Reçu {$group->name}",
            "{$name} a payé ".Fcfa::format($operation->amount_fcfa + $supplement + $penalty).' le '.$operation->paid_on->format('d/m/Y').' ('.$operation->method->label().').',
        ];
        if ($supplement > 0) {
            // RM-26 : quand tous les membres paient la commission, le reçu détaille le supplément.
            $lines[] = 'Dont cotisation : '.Fcfa::format($operation->amount_fcfa).', supplément commission du responsable : '.Fcfa::format($supplement).'.';
        }
        if ($penalty > 0) {
            $lines[] = 'Dont pénalités de retard : '.Fcfa::format($penalty).'.';
        }
        if ($allocation['completed'] !== []) {
            $dates = collect($allocation['completed'])->map(fn ($d) => $d->format('d/m/Y'))->implode(', ');
            $lines[] = "Échéance(s) réglée(s) : {$dates}.";
        }
        if ($allocation['partial'] !== null) {
            $lines[] = 'Échéance du '.$allocation['partial']['due_on']->format('d/m/Y').' : reste '.Fcfa::format($allocation['partial']['remaining']).'.';
        }
        $lines[] = 'Situation : '.$this->ledger->balance($operation->membership)->summary().'.';
        $lines[] = 'Reçu n° '.$operation->id;

        return implode("\n", $lines);
    }

    /** Reçu de versement : cagnotte brute, commission, montant net (specs 4.6). */
    public function payout(Operation $operation): string
    {
        $operation->loadMissing(['membership.user', 'membership.group', 'turn.cycle']);
        $group = $operation->membership->group;
        $commission = Operation::where('related_id', $operation->id)->where('type', OperationType::Commission)->first();
        // RM-09 : la retenue est une cotisation liée au versement (avec son éventuelle part de pénalités).
        $retained = Operation::where('related_id', $operation->id)->where('type', OperationType::Cotisation)->notCancelled()->first();
        $withheld = $retained ? $retained->amount_fcfa + (int) $retained->related()->notCancelled()->sum('amount_fcfa') : 0;
        $gross = $group->amount_fcfa * $operation->turn->cycle->turns()->count(); // RM-06

        $lines = ["Versement {$group->name} - tour {$operation->turn->position}", 'Cagnotte : '.Fcfa::format($gross)];
        if ($commission) {
            $lines[] = 'Commission du responsable ('.$this->payouts->ruleFor($operation->turn)->shortLabel().') : '
                .Fcfa::format($commission->amount_fcfa)
                .($operation->amount_fcfa + $withheld === $gross ? ', payée par les membres' : '');
        }
        if ($withheld > 0) {
            $lines[] = 'Retenue pour retard (cotisations et pénalités) : '.Fcfa::format($withheld);
        }
        $lines[] = "Montant reçu par {$operation->membership->user->name} : ".Fcfa::format($operation->amount_fcfa);
        $lines[] = 'Le '.$operation->paid_on->format('d/m/Y').' ('.$operation->method->label().'). Reçu n° '.$operation->id;

        return implode("\n", $lines);
    }
}
