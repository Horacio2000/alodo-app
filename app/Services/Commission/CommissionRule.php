<?php

namespace App\Services\Commission;

use App\Support\Fcfa;

/**
 * La commission du responsable telle qu'elle est rangée dans groups.rules.commission
 * (specs, section 4.6) :
 *   mode   : fixed (montant fixe), percent (pourcentage), share (une ou plusieurs parts)
 *   value  : FCFA si fixed, points de base si percent (500 = 5 %), nombre de parts si share
 *   payer  : beneficiary (retenue sur la cagnotte) ou members (supplément sur chaque cotisation)
 *   beneficiary_membership_id : le responsable qui la perçoit (président ou trésorier)
 */
final readonly class CommissionRule
{
    public function __construct(
        public bool $enabled,
        public string $mode = 'fixed',
        public int $value = 0,
        public string $payer = 'beneficiary',
        public ?int $beneficiaryMembershipId = null,
    ) {}

    public static function fromArray(?array $data): self
    {
        $data ??= [];

        return new self(
            enabled: (bool) ($data['enabled'] ?? false),
            mode: $data['mode'] ?? 'fixed',
            value: (int) ($data['value'] ?? 0),
            payer: $data['payer'] ?? 'beneficiary',
            beneficiaryMembershipId: isset($data['beneficiary_membership_id']) ? (int) $data['beneficiary_membership_id'] : null,
        );
    }

    public static function disabled(): self
    {
        return new self(enabled: false);
    }

    public function toArray(): array
    {
        if (! $this->enabled) {
            return ['enabled' => false];
        }

        return [
            'enabled' => true,
            'mode' => $this->mode,
            'value' => $this->value,
            'payer' => $this->payer,
            'beneficiary_membership_id' => $this->beneficiaryMembershipId,
        ];
    }

    public function isActive(): bool
    {
        return $this->enabled && $this->value > 0;
    }

    public function paidByMembers(): bool
    {
        return $this->isActive() && $this->payer === 'members';
    }

    /** Le calcul pour un tour : cagnotte brute, commission, montant net, supplément par main. */
    public function breakdown(int $amount, int $totalShares): CommissionBreakdown
    {
        if (! $this->isActive()) {
            $gross = $amount * $totalShares;

            return new CommissionBreakdown(gross: $gross, commission: 0, net: $gross, supplementPerShare: 0);
        }

        return (new CommissionCalculator)->calculate($amount, $totalShares, $this->mode, $this->value, $this->payer);
    }

    /** « 5 % », « 2 000 FCFA », « 1 part » : la valeur lisible, pour les reçus. */
    public function shortLabel(): string
    {
        return match ($this->mode) {
            'percent' => self::percent($this->value).' %',
            'share' => $this->value.' part'.($this->value > 1 ? 's' : ''),
            default => Fcfa::format($this->value),
        };
    }

    /**
     * Phrase complète montrée aux membres avant leur adhésion et dans les règles (RM-25).
     * $amount : la cotisation par main, pour traduire « 1 part » en francs.
     */
    public function describe(int $amount): string
    {
        if (! $this->isActive()) {
            return 'Aucune commission';
        }

        $what = match ($this->mode) {
            'percent' => self::percent($this->value).' % de la cagnotte à chaque tour',
            'share' => $this->shortLabel().' ('.Fcfa::format($amount * $this->value).') à chaque tour',
            default => Fcfa::format($this->value).' à chaque tour',
        };

        $who = $this->payer === 'members'
            ? 'payée par tous les membres (petit supplément sur chaque cotisation)'
            : 'retenue sur la cagnotte du bénéficiaire';

        return "{$what}, {$who}";
    }

    /** 500 points de base -> « 5 » ; 250 -> « 2,5 ». */
    public static function percent(int $basisPoints): string
    {
        return rtrim(rtrim(number_format($basisPoints / 100, 2, ',', ''), '0'), ',');
    }
}
