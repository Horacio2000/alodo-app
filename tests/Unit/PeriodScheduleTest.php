<?php

namespace Tests\Unit;

use App\Enums\Frequency;
use App\Services\Ledger\PeriodSchedule;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class PeriodScheduleTest extends TestCase
{
    public function test_echeances_mensuelles_sans_deborder_en_fevrier(): void
    {
        $dates = PeriodSchedule::dueDates(CarbonImmutable::parse('2026-01-31'), Frequency::Mensuelle, 3);

        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31'], array_map(fn ($d) => $d->toDateString(), $dates));
    }

    public function test_echeances_hebdomadaires_et_quotidiennes(): void
    {
        $start = CarbonImmutable::parse('2026-01-05');

        $this->assertSame('2026-01-19', PeriodSchedule::dueDate($start, Frequency::Hebdomadaire, 2)->toDateString());
        $this->assertSame('2026-01-07', PeriodSchedule::dueDate($start, Frequency::Quotidienne, 2)->toDateString());
    }

    public function test_nombre_d_echeances_arrivees(): void
    {
        $start = CarbonImmutable::parse('2026-01-05');

        $this->assertSame(0, PeriodSchedule::dueCountAt($start, Frequency::Mensuelle, CarbonImmutable::parse('2026-01-04')));
        $this->assertSame(1, PeriodSchedule::dueCountAt($start, Frequency::Mensuelle, CarbonImmutable::parse('2026-01-05')), 'le jour même compte');
        $this->assertSame(3, PeriodSchedule::dueCountAt($start, Frequency::Mensuelle, CarbonImmutable::parse('2026-03-10')));
        // Tontine rotative de 2 tours : jamais plus de 2 échéances, même un an plus tard.
        $this->assertSame(2, PeriodSchedule::dueCountAt($start, Frequency::Mensuelle, CarbonImmutable::parse('2027-01-01'), 2));
    }
}
