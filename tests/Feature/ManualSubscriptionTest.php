<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lot 9 : l'administrateur active ou désactive un abonnement à la main. */
class ManualSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $president;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10');
        config(['alodo.subscription.monthly_fcfa' => 2000]);
        $this->admin = User::factory()->create(['name' => 'Horacio']);
        $this->admin->forceFill(['is_admin' => true])->save();
        $this->group = Group::factory()->create(['name' => 'Tontine du lundi']);
        $this->president = User::factory()->create();
        $this->joinGroup($this->president, $this->group, Role::President);
    }

    private function activate(int $months, int $amount = 0, string $note = 'Offert pour le pilote')
    {
        return $this->actingAs($this->admin)->post(route('admin.groups.subscription.activate', $this->group), [
            'months' => $months, 'amount_fcfa' => $amount, 'note' => $note,
        ]);
    }

    public function test_l_admin_active_un_abonnement_offert(): void
    {
        $this->actingAs($this->admin)->get(route('admin.groups.show', $this->group))->assertOk()->assertSee("Pas d'abonnement en cours", false);

        $this->activate(2)->assertSessionHas('status', "Abonnement actif jusqu'au 09/05/2026.");

        $subscription = Subscription::sole();
        $this->assertSame(Subscription::PAID, $subscription->status);
        $this->assertSame(Subscription::MANUAL, $subscription->provider);
        $this->assertSame(0, $subscription->amount_fcfa);
        $this->assertDatabaseHas('audit_logs', ['action' => 'subscription.activated', 'user_id' => $this->admin->id, 'group_id' => $this->group->id]);

        // Le président voit son abonnement actif.
        $this->actingAs($this->president)->get(route('subscription.show', $this->group))
            ->assertSee("Abonnement actif jusqu'au 09/05/2026")
            ->assertSee('Activé par Alodo');
    }

    public function test_activer_encore_prolonge_a_la_suite(): void
    {
        $this->activate(1, 2000, 'Payé en espèces');
        $this->activate(1, 2000, 'Payé en espèces');

        $this->assertSame('2026-05-09', Subscription::latest('id')->first()->ends_on->toDateString());
    }

    public function test_l_admin_desactive_l_abonnement_avec_un_motif(): void
    {
        $this->activate(3);

        $this->actingAs($this->admin)->post(route('admin.groups.subscription.deactivate', $this->group), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->admin)->post(route('admin.groups.subscription.deactivate', $this->group), ['reason' => 'Paiement contesté'])
            ->assertSessionHas('status', 'Abonnement désactivé.');

        $subscription = Subscription::sole();
        $this->assertSame(Subscription::CANCELLED, $subscription->status);
        $this->assertSame('Paiement contesté', $subscription->cancellation_reason);
        $this->assertDatabaseHas('audit_logs', ['action' => 'subscription.deactivated']);

        // La ligne reste visible, barrée, et le groupe n'est plus abonné.
        $this->actingAs($this->admin)->get(route('admin.groups.show', $this->group))
            ->assertSee("Pas d'abonnement en cours", false)
            ->assertSee('Paiement contesté');
    }

    public function test_desactiver_sans_abonnement_en_cours_est_refuse(): void
    {
        $this->actingAs($this->admin)->post(route('admin.groups.subscription.deactivate', $this->group), ['reason' => 'Erreur'])
            ->assertSessionHasErrors('reason');
    }

    public function test_seul_un_administrateur_peut_le_faire(): void
    {
        $this->actingAs($this->president)->get(route('admin.groups.show', $this->group))->assertForbidden();
        $this->actingAs($this->president)->post(route('admin.groups.subscription.activate', $this->group), ['months' => 12, 'amount_fcfa' => 0])->assertForbidden();
        $this->assertSame(0, Subscription::count());
    }

    public function test_en_mode_manuel_le_president_ne_voit_pas_de_paiement_en_ligne(): void
    {
        config(['alodo.subscription.gateway' => 'manuel']);

        $this->actingAs($this->president)->get(route('subscription.show', $this->group))
            ->assertOk()
            ->assertSee("Le paiement en ligne n'est pas encore ouvert", false)
            ->assertDontSee('Payer par Mobile Money');
        $this->actingAs($this->president)->post(route('subscription.store', $this->group), ['months' => 1, 'phone' => '01 97 00 00 09'])->assertNotFound();
    }
}
