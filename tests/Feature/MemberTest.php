<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\User;
use App\Services\Members\MemberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Membres : F-05, F-06, US-02, liens personnels (specs section 6). */
class MemberTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->president = User::factory()->create();
        $this->group = Group::factory()->create();
        $this->joinGroup($this->president, $this->group, Role::President);
    }

    private function addMember(array $data = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->president)->post("/groupes/{$this->group->id}/membres", array_merge([
            'name' => 'Kossi Agbo', 'phone' => '01 96 00 00 01', 'shares' => 1,
        ], $data));
    }

    public function test_ajouter_un_membre(): void
    {
        $this->addMember(['shares' => 2])->assertRedirect();

        $membership = Membership::where('role', Role::Membre)->firstOrFail();
        $this->assertSame('+2290196000001', $membership->user->phone);
        $this->assertSame(2, $membership->shares);
    }

    public function test_un_numero_deja_dans_le_groupe_est_refuse(): void
    {
        $this->addMember();
        $this->addMember(['name' => 'Autre nom', 'phone' => '0196000001'])->assertSessionHasErrors('phone'); // US-02

        $this->assertSame(2, $this->group->memberships()->count());
    }

    public function test_un_compte_existant_est_reutilise_sans_changer_son_nom(): void
    {
        $afi = User::factory()->create(['phone' => '+2290196000001', 'name' => 'Afi']);

        $this->addMember(['name' => 'Autre nom']);

        $this->assertSame('Afi', $afi->fresh()->name); // RM-17 : un seul compte par numéro
        $this->assertSame(Role::Membre, $afi->roleIn($this->group));
    }

    public function test_le_tresorier_peut_ajouter_un_membre_mais_pas_un_simple_membre(): void
    {
        $tresorier = User::factory()->create();
        $this->joinGroup($tresorier, $this->group, Role::Tresorier);
        $membre = User::factory()->create();
        $this->joinGroup($membre, $this->group);

        $this->addMember([], $tresorier)->assertRedirect();
        $this->addMember(['phone' => '0196000002'], $membre)->assertForbidden(); // NF-11
    }

    public function test_seul_le_president_attribue_les_roles(): void
    {
        $tresorier = User::factory()->create();
        $this->joinGroup($tresorier, $this->group, Role::Tresorier);
        $m = $this->joinGroup(User::factory()->create(), $this->group);
        $url = "/groupes/{$this->group->id}/membres/{$m->id}";

        $this->actingAs($tresorier)->put($url, ['shares' => 1, 'role' => 'tresorier'])->assertForbidden();
        $this->actingAs($this->president)->put($url, ['shares' => 1, 'role' => 'tresorier'])->assertRedirect();

        $this->assertSame(Role::Tresorier, $m->fresh()->role); // F-06
    }

    public function test_impossible_de_nommer_un_second_president(): void
    {
        $m = $this->joinGroup(User::factory()->create(), $this->group);

        $this->actingAs($this->president)
            ->put("/groupes/{$this->group->id}/membres/{$m->id}", ['shares' => 1, 'role' => 'president'])
            ->assertSessionHasErrors('role');
    }

    public function test_desactiver_garde_l_adhesion_et_reactiver(): void
    {
        $m = $this->joinGroup(User::factory()->create(), $this->group);
        $url = "/groupes/{$this->group->id}/membres/{$m->id}/statut";

        $this->actingAs($this->president)->patch($url);
        $this->assertFalse($m->fresh()->active);
        $this->assertModelExists($m);

        $this->actingAs($this->president)->patch($url);
        $this->assertTrue($m->fresh()->active);
    }

    public function test_le_president_ne_peut_pas_etre_desactive(): void
    {
        $presidency = $this->group->memberships()->where('user_id', $this->president->id)->first();

        $this->actingAs($this->president)
            ->patch("/groupes/{$this->group->id}/membres/{$presidency->id}/statut")
            ->assertSessionHasErrors('membership');
    }

    public function test_un_membre_d_un_autre_groupe_renvoie_404(): void
    {
        $ailleurs = $this->joinGroup(User::factory()->create(), Group::factory()->create());

        // Cloisonnement : on ne peut pas atteindre l'adhésion d'un autre groupe en changeant l'id.
        $this->actingAs($this->president)->get("/groupes/{$this->group->id}/membres/{$ailleurs->id}")->assertNotFound();
    }

    public function test_un_simple_membre_ne_voit_que_sa_propre_fiche(): void
    {
        $moi = User::factory()->create();
        $maFiche = $this->joinGroup($moi, $this->group);
        $autre = $this->joinGroup(User::factory()->create(), $this->group);

        $this->actingAs($moi)->get("/groupes/{$this->group->id}/membres/{$maFiche->id}")->assertOk();
        $this->actingAs($moi)->get("/groupes/{$this->group->id}/membres/{$autre->id}")->assertForbidden();
    }

    public function test_envoyer_le_lien_ouvre_whatsapp_et_le_lien_ouvre_l_espace_membre(): void
    {
        $m = $this->joinGroup(User::factory()->create(['phone' => '+2290196000009', 'name' => 'Kossi']), $this->group);

        $response = $this->actingAs($this->president)->post("/groupes/{$this->group->id}/membres/{$m->id}/lien");

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/2290196000009?text=', $location);

        // On retrouve le lien dans le message, et le jeton n'est stocké que haché.
        preg_match('#/a/([A-Za-z0-9]{40})#', urldecode($location), $match);
        $token = $match[1];
        $this->assertSame(MemberService::hashToken($token), $m->fresh()->access_token);

        auth()->logout();
        $this->get("/a/{$token}")->assertOk()->assertSee('Bonjour Kossi');
    }

    public function test_un_nouveau_lien_remplace_l_ancien_et_un_lien_revoque_ne_marche_plus(): void
    {
        $m = $this->joinGroup(User::factory()->create(), $this->group);
        $service = app(MemberService::class);

        $old = basename($service->issueAccessLink($m, $this->president));
        $new = basename($service->issueAccessLink($m, $this->president));

        $this->get("/a/{$old}")->assertNotFound();
        $this->get("/a/{$new}")->assertOk();

        $service->revokeAccessLink($m, $this->president);
        $this->get("/a/{$new}")->assertNotFound();
    }

    public function test_le_lien_d_un_membre_desactive_ne_marche_plus(): void
    {
        $m = $this->joinGroup(User::factory()->create(), $this->group);
        $token = basename(app(MemberService::class)->issueAccessLink($m, $this->president));

        app(MemberService::class)->setActive($m, false, $this->president);

        $this->get("/a/{$token}")->assertNotFound();
    }
}
