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
        public int $dueBeforeJoining = 0, // QA-07 : part du dû qui tombait AVANT l'arrivée du membre
        public int $dueOnToday = 0,      // QA-21 : montant de l'échéance qui tombe AUJOURD'HUI (0 sinon)
    ) {}

    /** La même situation, avec les pénalités restant à payer. */
    public function withPenalties(int $penalties): self
    {
        return new self($this->perPeriod, $this->dueCount, $this->paid, $this->nextUnpaidDueOn, $this->paidOnNext, $this->dueTotal, max(0, $penalties), $this->dueBeforeJoining, $this->dueOnToday);
    }

    /** La même situation, en sachant combien était dû avant l'arrivée du membre (QA-07). */
    public function withDueBeforeJoining(int $amount): self
    {
        return new self($this->perPeriod, $this->dueCount, $this->paid, $this->nextUnpaidDueOn, $this->paidOnNext, $this->dueTotal, $this->penalties, max(0, $amount), $this->dueOnToday);
    }

    /** La même situation, en sachant combien d'échéance tombe aujourd'hui (QA-21). */
    public function withDueOnToday(int $amount): self
    {
        return new self($this->perPeriod, $this->dueCount, $this->paid, $this->nextUnpaidDueOn, $this->paidOnNext, $this->dueTotal, $this->penalties, $this->dueBeforeJoining, max(0, $amount));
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

    /**
     * QA-07 : ce qu'un membre arrivé en cours de cycle doit encore pour les échéances d'AVANT son arrivée.
     * Ses paiements règlent d'abord les échéances d'après son arrivée : c'est le rattrapage qui attend.
     */
    public function catchUp(): int
    {
        $lateAfterJoining = max(0, $this->due() - $this->dueBeforeJoining - $this->paid);

        return $this->late() - $lateAfterJoining;
    }

    /**
     * QA-21 : ce qui reste à payer sur l'échéance du JOUR. Ce n'est pas encore un retard.
     * Les paiements règlent les échéances dans l'ordre : celle d'aujourd'hui est la dernière servie.
     */
    public function dueToday(): int
    {
        return min($this->dueOnToday, $this->late() - $this->catchUp());
    }

    /** Le vrai retard : échéances d'après son arrivée, dont la date est PASSÉE, pas réglées. */
    public function overdue(): int
    {
        return $this->late() - $this->catchUp() - $this->dueToday();
    }

    /** En retard = une échéance passée (et d'après son arrivée) n'est pas réglée. Le rattrapage n'est pas un retard. */
    public function isLate(): bool
    {
        return $this->overdue() > 0;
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
        $parts = array_filter([
            $this->isLate() ? 'En retard de '.Fcfa::format($this->overdue()) : null,
            $this->catchUp() > 0 ? 'À rattraper : '.Fcfa::format($this->catchUp()) : null,
            $this->dueToday() > 0 ? 'À payer aujourd\'hui : '.Fcfa::format($this->dueToday()) : null,
        ]);
        $text = match (true) {
            // « En retard de 5 000 FCFA, à rattraper : … » : la 1re partie garde sa majuscule.
            $parts !== [] => implode(', ', array_map(
                fn (string $part, int $i) => $i === 0 ? $part : mb_strtolower(mb_substr($part, 0, 1)).mb_substr($part, 1),
                $parts = array_values($parts),
                array_keys($parts),
            )),
            $this->advance() > 0 => 'À jour, avance de '.Fcfa::format($this->advance()),
            default => 'À jour',
        };

        return $this->penalties > 0 ? $text.', pénalités dues '.Fcfa::format($this->penalties) : $text;
    }
}
