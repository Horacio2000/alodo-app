<?php

namespace Tests\Unit;

use App\Services\Commission\CommissionRule;
use Tests\TestCase;

/** Affichage de la commission aux membres (RM-25) et calcul par tour (specs 4.6). */
class CommissionRuleTest extends TestCase
{
    public function test_phrases_montrees_aux_membres(): void
    {
        $this->assertSame('Aucune commission', CommissionRule::disabled()->describe(5000));
        $this->assertSame(
            '5 % de la cagnotte à chaque tour, retenue sur la cagnotte du bénéficiaire',
            (new CommissionRule(true, 'percent', 500))->describe(5000),
        );
        $this->assertSame(
            '2 000 FCFA à chaque tour, payée par tous les membres (petit supplément sur chaque cotisation)',
            (new CommissionRule(true, 'fixed', 2000, 'members'))->describe(5000),
        );
        $this->assertSame('1 part (5 000 FCFA) à chaque tour, retenue sur la cagnotte du bénéficiaire', (new CommissionRule(true, 'share', 1))->describe(5000));
        $this->assertSame('2,5', CommissionRule::percent(250));
    }

    public function test_exemple_du_cahier_des_charges(): void
    {
        // 12 membres, 5 000 FCFA : cagnotte de 60 000 FCFA (cahier des charges, section 9.9).
        $this->assertSame(58000, (new CommissionRule(true, 'fixed', 2000))->breakdown(5000, 12)->net);
        $this->assertSame(57000, (new CommissionRule(true, 'percent', 500))->breakdown(5000, 12)->net);
        $this->assertSame(55000, (new CommissionRule(true, 'share', 1))->breakdown(5000, 12)->net);
        $this->assertSame(167, (new CommissionRule(true, 'fixed', 2000, 'members'))->breakdown(5000, 12)->supplementPerShare);
        $this->assertSame(250, (new CommissionRule(true, 'percent', 500, 'members'))->breakdown(5000, 12)->supplementPerShare);
        $this->assertSame(417, (new CommissionRule(true, 'share', 1, 'members'))->breakdown(5000, 12)->supplementPerShare);

        // Désactivée : la cagnotte entière.
        $this->assertSame(60000, CommissionRule::disabled()->breakdown(5000, 12)->net);
    }
}
