<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Mutuelle;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Groupes, rôles par groupe (RM-17 à RM-19) et rattachement à une Mutuelle (RM-30). */
class GroupTest extends TestCase
{
    use RefreshDatabase;

    private function validGroup(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Tontine des commerçantes',
            'type' => 'rotative',
            'amount_fcfa' => 5000,
            'frequency' => 'mensuelle',
            'starts_on' => now()->addDay()->toDateString(),
        ], $overrides);
    }

    public function test_le_createur_devient_president_et_les_regles_du_modele_sont_copiees(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/groupes', $this->validGroup())->assertRedirect();

        $group = Group::firstOrFail();
        $this->assertSame(Role::President, $user->roleIn($group));
        $this->assertSame(500, $group->rule('penalty_fcfa'));       // valeur du modèle "Rotative"
        $this->assertFalse($group->rule('commission.enabled'));     // RM-23 : désactivée par défaut
        $this->assertTrue(AuditLog::where('action', 'group.created')->exists());
    }

    public function test_creer_un_groupe_directement_dans_sa_mutuelle(): void
    {
        $mutuelle = Mutuelle::factory()->create();

        $this->actingAs($mutuelle->owner)->post('/groupes', $this->validGroup(['mutuelle_id' => $mutuelle->id]));

        $this->assertSame($mutuelle->id, Group::firstOrFail()->mutuelle_id);
    }

    public function test_impossible_de_creer_un_groupe_dans_la_mutuelle_d_un_autre(): void
    {
        $autre = Mutuelle::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post('/groupes', $this->validGroup(['mutuelle_id' => $autre->id]))
            ->assertSessionHasErrors('mutuelle_id');

        $this->assertDatabaseCount('groups', 0);
    }

    public function test_montant_entier_obligatoire(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/groupes', $this->validGroup(['amount_fcfa' => '5000.50']))
            ->assertSessionHasErrors('amount_fcfa'); // RM-03
    }

    public function test_le_role_depend_du_groupe(): void
    {
        $afi = User::factory()->create();
        [$a, $b, $c] = Group::factory()->count(3)->create();
        $this->joinGroup($afi, $a, Role::President);
        $this->joinGroup($afi, $b, Role::Tresorier);
        $this->joinGroup($afi, $c, Role::Membre);

        // RM-18 : présidente de A, trésorière de B, membre de C.
        $this->assertSame(Role::President, $afi->roleIn($a));
        $this->assertSame(Role::Tresorier, $afi->roleIn($b));
        $this->assertSame(Role::Membre, $afi->roleIn($c));

        $this->actingAs($afi)->get('/tableau-de-bord')
            ->assertOk()
            ->assertSee(['Président', 'Trésorier', 'Membre']);
    }

    public function test_une_seule_adhesion_par_personne_et_par_groupe(): void
    {
        $user = User::factory()->create();
        $group = Group::factory()->create();
        $this->joinGroup($user, $group);

        $this->expectException(QueryException::class);
        $this->joinGroup($user, $group, Role::Tresorier);
    }

    public function test_un_non_membre_ne_voit_pas_le_groupe(): void
    {
        $group = Group::factory()->create();

        $this->actingAs(User::factory()->create())->get("/groupes/{$group->id}")->assertForbidden(); // RM-19
    }

    public function test_un_membre_desactive_ne_voit_plus_le_groupe(): void
    {
        $user = User::factory()->create();
        $group = Group::factory()->create();
        $this->joinGroup($user, $group)->update(['active' => false]);

        $this->actingAs($user)->get("/groupes/{$group->id}")->assertForbidden();
    }

    public function test_le_president_responsable_rattache_puis_detache_son_groupe(): void
    {
        $mutuelle = Mutuelle::factory()->create();
        $group = Group::factory()->create();
        $this->joinGroup($mutuelle->owner, $group, Role::President);

        $this->actingAs($mutuelle->owner)
            ->put("/groupes/{$group->id}/mutuelle", ['mutuelle_id' => $mutuelle->id])
            ->assertRedirect(route('groups.show', $group));
        $this->assertSame($mutuelle->id, $group->fresh()->mutuelle_id);

        $this->actingAs($mutuelle->owner)->put("/groupes/{$group->id}/mutuelle", ['mutuelle_id' => '']);
        $this->assertNull($group->fresh()->mutuelle_id);

        $this->assertSame(1, AuditLog::where('action', 'mutuelle.group_attached')->count());
        $this->assertSame(1, AuditLog::where('action', 'mutuelle.group_detached')->count());
    }

    public function test_un_tresorier_ne_peut_pas_rattacher_le_groupe(): void
    {
        $mutuelle = Mutuelle::factory()->create();
        $group = Group::factory()->create();
        $this->joinGroup($mutuelle->owner, $group, Role::Tresorier);

        $this->actingAs($mutuelle->owner)
            ->put("/groupes/{$group->id}/mutuelle", ['mutuelle_id' => $mutuelle->id])
            ->assertForbidden();

        $this->assertNull($group->fresh()->mutuelle_id);
    }

    public function test_un_president_ne_peut_pas_rattacher_son_groupe_a_la_mutuelle_d_un_autre(): void
    {
        $president = User::factory()->create();
        $group = Group::factory()->create();
        $this->joinGroup($president, $group, Role::President);
        $autre = Mutuelle::factory()->create();

        $this->actingAs($president)
            ->put("/groupes/{$group->id}/mutuelle", ['mutuelle_id' => $autre->id])
            ->assertForbidden();
    }

    public function test_un_president_ne_peut_pas_sortir_le_groupe_d_une_mutuelle_qui_n_est_pas_la_sienne(): void
    {
        $mutuelleDeQuelquUn = Mutuelle::factory()->create();
        $group = Group::factory()->create(['mutuelle_id' => $mutuelleDeQuelquUn->id]);
        $president = User::factory()->create();
        $this->joinGroup($president, $group, Role::President);

        $this->actingAs($president)
            ->put("/groupes/{$group->id}/mutuelle", ['mutuelle_id' => ''])
            ->assertForbidden();

        $this->assertSame($mutuelleDeQuelquUn->id, $group->fresh()->mutuelle_id);
    }

    public function test_un_groupe_appartient_a_une_seule_mutuelle(): void
    {
        $owner = User::factory()->create();
        [$m1, $m2] = Mutuelle::factory()->count(2)->create(['owner_user_id' => $owner->id]);
        $group = Group::factory()->create(['mutuelle_id' => $m1->id]);
        $this->joinGroup($owner, $group, Role::President);

        // Déplacer le groupe : il quitte m1 pour m2 (une seule Mutuelle à la fois, RM-30).
        $this->actingAs($owner)->put("/groupes/{$group->id}/mutuelle", ['mutuelle_id' => $m2->id]);

        $this->assertSame($m2->id, $group->fresh()->mutuelle_id);
        $this->assertSame(0, $m1->groups()->count());
    }

    public function test_la_page_du_groupe_affiche_le_role(): void
    {
        $user = User::factory()->create();
        $group = Group::factory()->create(['name' => 'Tontine Akpakpa']);
        $this->joinGroup($user, $group, Role::Tresorier);

        $this->actingAs($user)->get("/groupes/{$group->id}")
            ->assertOk()
            ->assertSee('Tontine Akpakpa')
            ->assertSee('Mon rôle : Trésorier');
    }
}
