<?php

namespace Tests\Unit;

use App\Enums\Frequency;
use App\Services\Ledger\BalanceCalculator;
use App\Services\Ledger\PeriodSchedule;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/** RM-01, RM-02, RM-04 : soldes calculés, paiements partiels et avances. */
class BalanceCalculatorTest extends TestCase
{
    private function dates(int $count = 12): array
    {
        return PeriodSchedule::dueDates(CarbonImmutable::parse('2026-01-05'), Frequency::Mensuelle, $count);
    }

    public function test_a_jour(): void
    {
        $b = BalanceCalculator::balance(5000, $this->dates(), dueCount: 2, paid: 10000);

        $this->assertSame(0, $b->late());
        $this->assertSame(0, $b->advance());
        $this->assertSame('À jour', $b->summary());
        $this->assertSame('2026-03-05', $b->nextUnpaidDueOn->toDateString());
    }

    public function test_paiement_partiel_le_reste_du_reste_affiche(): void
    {
        $b = BalanceCalculator::balance(5000, $this->dates(), dueCount: 2, paid: 8000);

        $this->assertSame(2000, $b->late());
        $this->assertSame('2026-02-05', $b->nextUnpaidDueOn->toDateString());
        $this->assertSame(3000, $b->paidOnNext);
        $this->assertSame('En retard de 2 000 FCFA', $b->summary());
    }

    public function test_avance(): void
    {
        $b = BalanceCalculator::balance(5000, $this->dates(), dueCount: 1, paid: 15000);

        $this->assertSame(10000, $b->advance());
        $this->assertSame('À jour, avance de 10 000 FCFA', $b->summary());
    }

    public function test_deux_mains_doivent_le_double(): void
    {
        // RM-01 : 2 mains x 5 000 = 10 000 par période.
        $b = BalanceCalculator::balance(2 * 5000, $this->dates(), dueCount: 1, paid: 5000);

        $this->assertSame(5000, $b->late());
    }

    public function test_imputation_la_plus_ancienne_d_abord(): void
    {
        // Déjà 3 000 versés sur janvier, puis un paiement de 12 000.
        $a = BalanceCalculator::allocate(5000, $this->dates(), paidBefore: 3000, amount: 12000);

        // Total 15 000 : janvier complété, puis février et mars réglés.
        $this->assertSame(['2026-01-05', '2026-02-05', '2026-03-05'], array_map(fn ($d) => $d->toDateString(), $a['completed']));
        $this->assertNull($a['partial'], '15 000 = exactement 3 échéances');
    }

    public function test_imputation_d_un_paiement_partiel(): void
    {
        $a = BalanceCalculator::allocate(5000, $this->dates(), paidBefore: 0, amount: 7000);

        $this->assertSame(['2026-01-05'], array_map(fn ($d) => $d->toDateString(), $a['completed']));
        $this->assertSame('2026-02-05', $a['partial']['due_on']->toDateString());
        $this->assertSame(3000, $a['partial']['remaining']);
    }

    public function test_echeances_de_montants_differents(): void
    {
        // Supplément de commission de 500 à partir de la 2e échéance (RM-24, RM-27).
        $amounts = [5000, 5500, 5500, 5500];
        $b = BalanceCalculator::balance($amounts, $this->dates(4), dueCount: 2, paid: 8000);

        $this->assertSame(10500, $b->due());
        $this->assertSame(2500, $b->late());
        $this->assertSame('2026-02-05', $b->nextUnpaidDueOn->toDateString());
        $this->assertSame(3000, $b->paidOnNext);
        $this->assertSame(5500, $b->perPeriod);

        $a = BalanceCalculator::allocate($amounts, $this->dates(4), paidBefore: 5000, amount: 6000);
        $this->assertSame(['2026-02-05'], array_map(fn ($d) => $d->toDateString(), $a['completed']));
        $this->assertSame(5000, $a['partial']['remaining']);
    }

    public function test_decoupage_cotisation_et_supplement(): void
    {
        // Échéances de 5 000 + 500 de supplément. Le supplément est réglé en premier dans chaque échéance.
        $split = BalanceCalculator::split([5000, 5000], [500, 500], paidBefore: 0, amount: 8000);
        $this->assertSame(['cotisation' => 7000, 'supplements' => [0 => 500, 1 => 500]], $split);

        // Paiement qui finit la 1re échéance (déjà 3 000 versés) : que de la cotisation.
        $split = BalanceCalculator::split([5000, 5000], [500, 500], paidBefore: 3000, amount: 2500);
        $this->assertSame(['cotisation' => 2500, 'supplements' => []], $split);

        // Au-delà des échéances connues : avance de cotisation.
        $split = BalanceCalculator::split([5000], [0], paidBefore: 0, amount: 12000);
        $this->assertSame(['cotisation' => 12000, 'supplements' => []], $split);
    }
}
