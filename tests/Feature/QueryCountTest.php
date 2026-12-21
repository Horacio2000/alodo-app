<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Group;
use App\Models\User;
use App\Services\Ledger\ContributionService;
use App\Services\Members\MemberService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * QA-09 : requêtes « N+1 ». Une page ne doit pas faire une requête de plus PAR MEMBRE :
 * sur un vieux téléphone en 3G, chaque requête rallonge l'attente, et un groupe de 40 membres
 * faisait plus de 100 requêtes. Le test compare le nombre de requêtes avec 5 puis 15 membres :
 * il doit rester le même.
 */
class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->president = User::where('phone', '+2290197000001')->firstOrFail();
        $this->group = Group::where('name', 'Tontine du lundi')->firstOrFail();
    }

    /** @return array<string, string> */
    private function pages(): array
    {
        return [
            'tableau de bord' => route('dashboard'),
            'page groupe' => route('groups.show', $this->group),
            'saisie cotisation' => route('contributions.create', $this->group),
            'rappels' => route('reminders.index', $this->group),
            'bilan' => route('reports.show', $this->group),
        ];
    }

    private function countQueries(string $url): int
    {
        $this->app['auth']->forgetGuards();
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });
        $this->actingAs($this->president)->get($url)->assertOk();

        return $count;
    }

    private function addMembers(int $howMany): void
    {
        for ($i = 0; $i < $howMany; $i++) {
            $membership = app(MemberService::class)->add($this->group->fresh(), 'Membre '.$i, '+22901970001'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 1, $this->president);
            app(ContributionService::class)->record($membership->fresh(), 5000, PaymentMethod::Especes, today()->toDateString(), $this->president);
        }
    }

    public function test_le_nombre_de_requetes_ne_grandit_pas_avec_le_nombre_de_membres(): void
    {
        $before = array_map(fn ($url) => $this->countQueries($url), $this->pages());
        $this->addMembers(10);

        foreach ($this->pages() as $name => $url) {
            DB::flushQueryLog();
            $after = $this->countQueries($url);
            $this->assertLessThanOrEqual($before[$name] + 2, $after, "{$name} : {$before[$name]} requêtes avec 5 membres, {$after} avec 15");
            $this->assertLessThanOrEqual(40, $after, "{$name} : trop de requêtes ({$after})");
        }
    }

    public function test_aucun_chargement_paresseux_sur_les_pages_lourdes(): void
    {
        // En mode strict, Laravel lève une erreur dès qu'une relation est chargée une par une dans une boucle.
        Model::preventLazyLoading();
        try {
            foreach ($this->pages() as $url) {
                $this->actingAs($this->president)->get($url)->assertOk();
            }
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
