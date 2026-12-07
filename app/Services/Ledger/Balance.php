<?php

namespace App\Services\Ledger;

use App\Support\Fcfa;
use Carbon\CarbonImmutable;

/**
 * Le solde d'un membre à une date donnée. Il est CALCULÉ, jamais saisi (RM-04).
 * "readonly" : une fois créé, l'objet ne change plus.
 */
final readonly class Balance
{
    public function __construct(
        public int $perPeriod,          // ce que demande la prochaine échéance (montant x mains, + supplément éventuel)
        public int $dueCount,           // nombre d'échéances arrivées
        public int $paid,               // total des cotisations non annulées
        public ?CarbonImmutable $nextUnpaidDueOn, // prochaine échéance pas encore réglée en entier
        public int $paidOnNext,         // déjà versé sur cette prochaine échéance (paiement partiel)
        public ?int $dueTotal = null,   // total dû à ce jour (si null : perPeriod x dueCount)
        public int $penalties = 0,      // pénalités pas encore payées (F-12), à part des cotisations
    ) {}

    /** La même situation, avec les pénalités restant à payer. */
    public function withPenalties(int $penalties): self
    {
        return new self($this->perPeriod, $this->dueCount, $this->paid, $this->nextUnpaidDueOn, $this->paidOnNext, $this->dueTotal, max(0, $penalties));
    }

    public function due(): int
    {
        return $this->dueTotal ?? $this->perPeriod * $this->dueCount;
    }

    /** Montant en retard (0 si à jour). */
    public function late(): int
    {
        return max(0, $this->due() - $this->paid);
    }

    /** Montant payé d'avance (0 s'il n'y en a pas). */
    public function advance(): int
    {
        return max(0, $this->paid - $this->due());
    }

    public function isLate(): bool
    {
        return $this->late() > 0;
    }

    /** Tout ce que le membre doit aujourd'hui : cotisations en retard + pénalités. */
    public function owed(): int
    {
        return $this->late() + $this->penalties;
    }

    /** Vrai s'il doit quelque chose (retard de cotisation OU pénalité impayée). */
    public function hasDebt(): bool
    {
        return $this->owed() > 0;
    }

    /** Phrase courte pour l'écran et les reçus. */
    public function summary(): string
    {
        $text = match (true) {
            $this->late() > 0 => 'En retard de '.Fcfa::format($this->late()),
            $this->advance() > 0 => 'À jour, avance de '.Fcfa::format($this->advance()),
            default => 'À jour',
        };

        return $this->penalties > 0 ? $text.', pénalités dues '.Fcfa::format($this->penalties) : $text;
    }
}
