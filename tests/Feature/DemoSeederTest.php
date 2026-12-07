<?php

namespace Tests\Feature;

use App\Enums\OperationType;
use App\Models\Group;
use App\Models\Operation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** php artisan migrate:fresh --seed doit marcher et donner une démo complète. */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_donnees_de_demo_se_chargent(): void
    {
        $this->seed();

        $afi = User::where('phone', '+2290197000001')->firstOrFail();
        $group = Group::where('name', 'Tontine du lundi')->firstOrFail();

        $this->assertTrue($afi->isPresidentOf($group));
        $this->assertTrue(Operation::where('type', OperationType::Versement)->exists());
        $this->assertTrue(Operation::where('type', OperationType::Penalite)->exists());

        $this->actingAs($afi)->get(route('groups.show', $group))->assertOk()->assertSee('Caisse sociale');
        $this->actingAs($afi)->get(route('reminders.index', $group))->assertOk()->assertSee('Rachida Bello');
        $this->actingAs($afi)->get(route('audit.index', $group))->assertOk()->assertSee('Pénalité automatique');
    }
}
