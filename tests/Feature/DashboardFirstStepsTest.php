<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Membership;
use App\Models\Mutuelle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lot 13 : la carte « Premiers pas » conseille la Mutuelle avant le groupe, sans l'imposer (RM-30). */
class DashboardFirstStepsTest extends TestCase
{
    use RefreshDatabase;

    public function test_nouveau_compte_les_deux_etapes_dans_l_ordre(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Premiers pas', 'Créez votre Mutuelle', 'Créez votre premier groupe'])
            ->assertSee('Passer directement à cette étape')
            ->assertSee(route('mutuelles.create'));
    }

    public function test_nouveau_compte_la_mutuelle_devient_le_bouton_principal(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('dashboard'))->getContent();

        $this->assertMatchesRegularExpression('#class="btn btn-compact btn-primaire"[^>]*>\+ Mutuelle#', str_replace("\n", ' ', $html));
        $this->assertMatchesRegularExpression('#class="btn btn-compact btn-contour"[^>]*>\+ Groupe#', str_replace("\n", ' ', $html));
    }

    public function test_une_mutuelle_sans_groupe_propose_d_y_creer_le_premier_groupe(): void
    {
        $user = User::factory()->create();
        $mutuelle = Mutuelle::factory()->create(['owner_user_id' => $user->id, 'name' => 'Nonvignon']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertSee('Votre Mutuelle Nonvignon est prête')
            ->assertSee(route('groups.create', ['mutuelle' => $mutuelle->id]), false)
            ->assertDontSee('Premiers pas');

        // Le lien ouvre le formulaire avec la Mutuelle déjà choisie.
        $this->get(route('groups.create', ['mutuelle' => $mutuelle->id]))
            ->assertSee('value="'.$mutuelle->id.'" selected', false);
    }

    public function test_presidente_sans_mutuelle_voit_un_conseil_qu_elle_peut_fermer(): void
    {
        $user = User::factory()->create();
        Membership::factory()->president()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('dashboard'))->assertSee('Rassemblez vos groupes sous une Mutuelle');

        $this->post(route('dashboard.mutuelle-hint.dismiss'))->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->mutuelle_hint_dismissed_at);

        // Fermé une fois, il ne revient plus.
        $this->get(route('dashboard'))->assertDontSee('Rassemblez vos groupes sous une Mutuelle');
    }

    public function test_un_tresorier_sans_mutuelle_ne_voit_pas_le_conseil(): void
    {
        $user = User::factory()->create();
        Membership::factory()->tresorier()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('dashboard'))->assertDontSee('Rassemblez vos groupes sous une Mutuelle');
    }

    public function test_mutuelle_et_groupe_plus_aucun_conseil(): void
    {
        $user = User::factory()->create();
        $mutuelle = Mutuelle::factory()->create(['owner_user_id' => $user->id]);
        Membership::factory()->president()->create([
            'user_id' => $user->id,
            'group_id' => Group::factory()->create(['mutuelle_id' => $mutuelle->id]),
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertDontSee('Premiers pas')
            ->assertDontSee('est prête')
            ->assertDontSee('Rassemblez vos groupes');
    }

    public function test_fermer_le_conseil_demande_d_etre_connecte(): void
    {
        $this->post(route('dashboard.mutuelle-hint.dismiss'))->assertRedirect(route('login'));
    }
}
