<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\User;
use App\Services\Ledger\ContributionService;
use App\Services\Ledger\PenaltyService;
use App\Support\Fcfa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rappels WhatsApp (F-18, US-04) et journal des actions (F-20). */
class RemindersJournalTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private User $tresorier;

    private Group $group;

    private Membership $kossi;

    private Membership $ama;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10');
        $this->group = Group::factory()->create([
            'name' => 'Tontine du lundi',
            'amount_fcfa' => 5000,
            'starts_on' => '2026-01-05',
            'rules' => ['penalty_fcfa' => 500, 'grace_days' => 3, 'social_fund_enabled' => false, 'commission' => ['enabled' => false]],
        ]);
        $this->president = User::factory()->create();
        $this->joinGroup($this->president, $this->group, Role::President);
        $this->tresorier = User::factory()->create();
        $this->joinGroup($this->tresorier, $this->group, Role::Tresorier);
        $this->kossi = $this->joinGroup(User::factory()->create(['name' => 'Kossi', 'phone' => '+2290196000001']), $this->group);
        $this->ama = $this->joinGroup(User::factory()->create(['name' => 'Ama', 'phone' => '+2290196000002']), $this->group);

        // Ama a tout payé à temps ; les autres non.
        foreach (['2026-01-05', '2026-02-05', '2026-03-05'] as $date) {
            app(ContributionService::class)->record($this->ama, 5000, PaymentMethod::Especes, $date, $this->tresorier);
        }
    }

    public function test_les_rappels_listent_les_retardataires_avec_le_message_pret(): void
    {
        app(PenaltyService::class)->applyAutomatic();

        $response = $this->actingAs($this->tresorier)->get(route('reminders.index', $this->group))->assertOk();

        $response->assertSee('Kossi')->assertDontSee('Ama');
        $expected = "Bonjour Kossi, petit rappel du groupe « Tontine du lundi ».\nCotisations en retard : ".Fcfa::format(15000)
            .".\nPénalités : ".Fcfa::format(1500).".\nTotal à régler : ".Fcfa::format(16500).'. Merci !';
        $response->assertSee('https://wa.me/2290196000001?text='.rawurlencode($expected), false);
    }

    public function test_un_simple_membre_n_a_pas_acces_aux_rappels(): void
    {
        $this->actingAs($this->kossi->user)->get(route('reminders.index', $this->group))->assertForbidden();
    }

    public function test_le_journal_est_reserve_au_president_et_lisible(): void
    {
        app(PenaltyService::class)->add($this->kossi, 1000, 'Absent à la réunion', $this->tresorier);

        $this->actingAs($this->tresorier)->get(route('audit.index', $this->group))->assertForbidden();

        $this->actingAs($this->president)->get(route('audit.index', $this->group))
            ->assertOk()
            ->assertSee('Pénalité ajoutée')
            ->assertSee('Motif : Absent à la réunion')
            ->assertSee('Cotisation enregistrée')
            ->assertSee($this->tresorier->name);
    }

    public function test_le_journal_montre_le_calcul_automatique(): void
    {
        app(PenaltyService::class)->applyAutomatic();

        $this->actingAs($this->president)->get(route('audit.index', $this->group))
            ->assertSee('Pénalité automatique')
            ->assertSee('Alodo (automatique)');
    }
}
