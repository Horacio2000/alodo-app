<?php

namespace Tests\Unit;

use App\Enums\Frequency;
use App\Services\Ledger\PeriodSchedule;
use App\Services\Ledger\Punctuality;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/** RM-34 : une cotisation est à temps si elle est réglée au plus tard à l'échéance + le délai de grâce. */
class PunctualityTest extends TestCase
{
    public function test_paiements_a_temps_et_en_retard(): void
    {
        $dates = PeriodSchedule::dueDates(CarbonImmutable::parse('2026-01-05'), Frequency::Mensuelle, 4);
        $payments = [
            [CarbonImmutable::parse('2026-01-07'), 5000], // janvier : dans le délai de 3 jours
            [CarbonImmutable::parse('2026-02-20'), 5000], // février : en retard
        ];

        // Le 10 mars : janvier, février et mars (5 + 3 = 8 mars) sont jugés ; avril pas encore.
        $result = Punctuality::count([5000, 5000, 5000, 5000], $dates, $payments, 3, CarbonImmutable::parse('2026-03-10'));

        $this->assertSame(['on_time' => 1, 'counted' => 3], $result);
    }

    public function test_une_avance_compte_a_temps(): void
    {
        $dates = PeriodSchedule::dueDates(CarbonImmutable::parse('2026-01-05'), Frequency::Mensuelle, 3);
        $payments = [[CarbonImmutable::parse('2026-01-02'), 15000]];

        $result = Punctuality::count([5000, 5000, 5000], $dates, $payments, 0, CarbonImmutable::parse('2026-04-01'));

        $this->assertSame(['on_time' => 3, 'counted' => 3], $result);
    }
}
