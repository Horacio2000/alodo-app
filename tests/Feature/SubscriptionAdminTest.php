<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Abonnement (F-21, RM-21) et administration de la plateforme (F-22). */
class SubscriptionAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private Group $group;

    private Membership $kossi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10');
        config(['alodo.subscription.monthly_fcfa' => 2000]);
        $this->group = Group::factory()->create(['name' => 'Tontine du lundi']);
        $this->president = User::factory()->create();
        $this->joinGroup($this->president, $this->group, Role::President);
        $this->kossi = $this->joinGroup(User::factory()->create(['name' => 'Kossi']), $this->group);
    }

    private function subscribe(int $months = 1): Subscription
    {
        $this->actingAs($this->president)
            ->post(route('subscription.store', $this->group), ['months' => $months, 'phone' => '01 97 00 00 09'])
            ->assertRedirect();
        $subscription = Subscription::latest('id')->firstOrFail();
        $this->actingAs($this->president)->post(route('subscription.confirm', $subscription->reference))
            ->assertRedirect(route('subscription.show', $this->group));

        return $subscription->fresh();
    }

    public function test_le_president_paie_et_l_abonnement_devient_actif(): void
    {
        $this->actingAs($this->president)->get(route('subscription.show', $this->group))->assertOk()->assertSee('Offre gratuite');

        $subscription = $this->subscribe(3);

        $this->assertSame(Subscription::PAID, $subscription->status);
        $this->assertSame(6000, $subscription->amount_fcfa);
        $this->assertSame('+2290197000009', $subscription->phone);
        $this->assertSame('2026-03-10', $subscription->starts_on->toDateString());
        $this->assertSame('2026-06-09', $subscription->ends_on->toDateString());
        $this->assertDatabaseHas('audit_logs', ['action' => 'subscription.paid', 'group_id' => $this->group->id]);
    }

    public function test_confirmer_deux_fois_ne_prolonge_pas_deux_fois(): void
    {
        $subscription = $this->subscribe();
        app(SubscriptionService::class)->confirm($subscription->reference);

        $this->assertSame('2026-04-09', $subscription->fresh()->ends_on->toDateString());
    }

    public function test_payer_avant_la_fin_ajoute_les_mois_a_la_suite(): void
    {
        $this->subscribe();
        $second = $this->subscribe();

        $this->assertSame('2026-04-10', $second->starts_on->toDateString());
        $this->assertSame('2026-05-09', $second->ends_on->toDateString());
    }

    public function test_alerte_avant_expiration_puis_expiration(): void
    {
        $this->subscribe();

        $this->travelTo('2026-04-03'); // 6 jours avant la fin
        $this->actingAs($this->president)->get(route('groups.show', $this->group))->assertSee('se termine dans 6 jour(s)');
        // L'alerte est pour le président, pas pour les membres.
        $this->actingAs($this->kossi->user)->get(route('groups.show', $this->group))->assertDontSee('se termine dans');

        $this->travelTo('2026-04-15');
        $this->actingAs($this->president)->get(route('groups.show', $this->group))->assertSee('Votre abonnement Alodo est terminé');
    }

    public function test_seul_le_president_gere_l_abonnement(): void
    {
        $this->actingAs($this->kossi->user)->get(route('subscription.show', $this->group))->assertForbidden();
        $this->actingAs($this->kossi->user)->post(route('subscription.store', $this->group), ['months' => 1, 'phone' => '0197000009'])->assertForbidden();
    }

    public function test_une_duree_non_proposee_est_refusee(): void
    {
        $this->actingAs($this->president)->post(route('subscription.store', $this->group), ['months' => 2, 'phone' => '0197000009'])
            ->assertSessionHasErrors('months');
        $this->assertSame(0, Subscription::count());
    }

    public function test_limite_de_l_offre_gratuite_quand_elle_est_configuree(): void
    {
        config(['alodo.subscription.free_max_members' => 2]); // président + Kossi : c'est plein

        $add = fn () => $this->actingAs($this->president)->post(route('members.store', $this->group), ['name' => 'Ama', 'phone' => '0197000020', 'shares' => 1]);
        $add()->assertSessionHasErrors('phone');

        $this->subscribe();
        $add()->assertSessionHasNoErrors();
    }

    public function test_l_administration_est_reservee_aux_administrateurs(): void
    {
        $this->actingAs($this->president)->get(route('admin.dashboard'))->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Groupes actifs');
        $this->actingAs($admin)->get(route('admin.groups', ['q' => 'lundi']))->assertOk()->assertSee('Tontine du lundi')->assertSee($this->president->name);
        $this->actingAs($admin)->get(route('admin.users', ['q' => 'Kossi']))->assertOk()->assertSee('Kossi');
    }

    public function test_suspendre_un_compte_le_deconnecte_et_le_reactiver_le_libere(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->post(route('admin.users.suspend', $this->kossi->user), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('admin.users.suspend', $this->kossi->user), ['reason' => 'Fraude signalée'])->assertSessionHasNoErrors();
        $this->assertTrue($this->kossi->user->fresh()->isSuspended());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.suspended', 'user_id' => $admin->id]);

        // Au prochain clic, Kossi est déconnecté.
        $this->actingAs($this->kossi->user->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($admin)->post(route('admin.users.reactivate', $this->kossi->user));
        $this->actingAs($this->kossi->user->fresh())->get(route('dashboard'))->assertOk();
    }

    public function test_un_administrateur_ne_peut_pas_etre_suspendu(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->post(route('admin.users.suspend', $admin), ['reason' => 'Test'])->assertSessionHasErrors('reason');
        $this->assertFalse($admin->fresh()->isSuspended());
    }

    public function test_la_commande_pour_nommer_un_administrateur(): void
    {
        $user = User::factory()->create(['phone' => '+2290197000050']);

        $this->artisan('alodo:admin', ['phone' => '01 97 00 00 50'])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);

        $this->artisan('alodo:admin', ['phone' => '0197000050', '--retirer' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->is_admin);
    }
}
