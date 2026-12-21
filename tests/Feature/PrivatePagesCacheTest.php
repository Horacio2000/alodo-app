<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * QA-08 : sur un téléphone partagé, le bouton « retour » ne doit pas réafficher une page privée
 * après la déconnexion. « no-store » interdit au navigateur de garder la page en mémoire.
 */
class PrivatePagesCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_pages_d_un_utilisateur_connecte_ne_sont_jamais_gardees(): void
    {
        $user = User::factory()->create();
        $group = Group::factory()->create();
        $this->joinGroup($user, $group, Role::President);

        foreach (['/tableau-de-bord', '/groupes/'.$group->id, '/profil'] as $url) {
            $cache = $this->actingAs($user)->get($url)->assertOk()->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cache, $url);
            $this->assertStringContainsString('private', $cache, $url);
        }
    }

    public function test_le_lien_personnel_d_un_membre_n_est_pas_garde_non_plus(): void
    {
        $group = Group::factory()->create();
        $membership = $this->joinGroup(User::factory()->create(), $group);
        $membership->update(['access_token' => str_repeat('a', 40)]);

        $this->assertStringContainsString('no-store', $this->get('/a/'.str_repeat('a', 40))->headers->get('Cache-Control'));
    }

    public function test_le_site_public_reste_cachable(): void
    {
        $this->assertStringNotContainsString('no-store', (string) $this->get('/')->headers->get('Cache-Control'));
    }
}
