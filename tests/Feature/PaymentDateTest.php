<?php

namespace Tests\Feature;

use App\Enums\OperationType;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\User;
use App\Services\Ledger\SocialFundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * QA-06 : une date de paiement ne peut être ni avant le début du groupe, ni dans le futur.
 * Avant, une cotisation datée de 1900 était acceptée et faussait le bilan et les pénalités.
 */
class PaymentDateTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private Group $group;

    private Membership $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10');
        $this->group = Group::factory()->create(['amount_fcfa' => 5000, 'starts_on' => '2026-01-05',
            'rules' => ['social_fund_enabled' => true, 'commission' => ['enabled' => false]]]);
        $this->president = User::factory()->create();
        $this->joinGroup($this->president, $this->group, Role::President);
        $this->member = $this->joinGroup(User::factory()->create(), $this->group);
    }

    private function contribute(string $date)
    {
        return $this->actingAs($this->president)->from(route('contributions.create', $this->group))
            ->post(route('contributions.store', $this->group), [
                'membership_id' => $this->member->id, 'amount_fcfa' => 5000, 'method' => 'especes',
                'paid_on' => $date, 'client_uuid' => (string) Str::uuid(),
            ]);
    }

    public function test_cotisation_datee_de_1900_refusee_avec_un_message_clair(): void
    {
        $this->contribute('1900-01-01')->assertSessionHasErrors(['paid_on' => 'La date ne peut pas être avant le début du groupe (05/01/2026).']);
        $this->assertSame(0, Operation::where('type', OperationType::Cotisation)->count());
    }

    public function test_la_veille_du_debut_est_refusee_le_jour_du_debut_accepte(): void
    {
        $this->contribute('2026-01-04')->assertSessionHasErrors('paid_on');
        $this->contribute('2026-01-05')->assertSessionHasNoErrors();
    }

    public function test_une_date_future_est_refusee_en_francais(): void
    {
        $this->contribute('2026-03-11')->assertSessionHasErrors(['paid_on' => 'La date ne peut pas être dans le futur.']);
    }

    public function test_versement_et_caisse_sociale_refusent_aussi_1900(): void
    {
        $this->actingAs($this->president)->post(route('payouts.store', $this->group), ['turn_id' => 1, 'method' => 'especes', 'paid_on' => '1900-01-01'])
            ->assertSessionHasErrors('paid_on');
        $this->actingAs($this->president)->post(route('social-fund.deposit', $this->group), ['amount_fcfa' => 500, 'method' => 'especes', 'paid_on' => '1900-01-01', 'note' => 'Don'])
            ->assertSessionHasErrors('paid_on');
        $this->actingAs($this->president)->post(route('social-fund.contributions', $this->group), ['memberships' => [$this->member->id], 'method' => 'especes', 'paid_on' => '1900-01-01'])
            ->assertSessionHasErrors('paid_on');
        $this->actingAs($this->president)->post(route('social-fund.withdraw', $this->group), ['membership_id' => $this->member->id, 'amount_fcfa' => 100, 'method' => 'especes', 'reason' => array_key_first(SocialFundService::REASONS), 'paid_on' => '1900-01-01'])
            ->assertSessionHasErrors('paid_on');
    }

    public function test_la_saisie_hors_ligne_refuse_aussi_1900(): void
    {
        $result = $this->actingAs($this->president)->postJson(route('sync.operations'), ['operations' => [[
            'client_uuid' => (string) Str::uuid(), 'group_id' => $this->group->id, 'membership_id' => $this->member->id,
            'amount_fcfa' => 5000, 'method' => 'especes', 'paid_on' => '1900-01-01',
        ]]])->assertOk()->json('results.0');

        $this->assertSame('refuse', $result['status']);
        $this->assertSame('La date ne peut pas être avant le début du groupe (05/01/2026).', $result['message']);
    }
}
