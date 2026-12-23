<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\User;
use App\Services\Auth\PinService;
use App\Services\Ledger\ContributionService;
use App\Services\Ledger\MemberLedger;
use App\Services\Turns\TurnScheduler;
use App\Support\Fcfa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/** QA, lot 2 : les problèmes mineurs de docs/qa.md que PHPUnit peut voir (les autres sont dans tests/e2e). */
class QaLot2Test extends TestCase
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
            'rules' => ['penalty_fcfa' => 500, 'grace_days' => 3, 'social_fund_enabled' => false, 'commission' => ['enabled' => false]]]);
        $this->president = User::factory()->create();
        $this->joinGroup($this->president, $this->group, Role::President);
        $this->member = $this->joinGroup(User::factory()->create(['name' => 'Kossi']), $this->group);
    }

    public function test_qa11_le_tableau_du_bilan_se_fait_defiler_au_clavier(): void
    {
        $this->actingAs($this->president)->get(route('reports.show', $this->group))->assertOk()
            ->assertSee('role="region" aria-label="Tableau du bilan" tabindex="0"', false);
    }

    public function test_qa13_lien_aller_au_contenu_dans_l_espace_connecte(): void
    {
        $this->actingAs($this->president)->get(route('dashboard'))->assertOk()
            ->assertSee('href="#contenu"', false)->assertSee('Aller au contenu')->assertSee('<main id="contenu"', false);
    }

    public function test_qa16_un_tour_dont_la_date_est_passee_est_signale_en_retard(): void
    {
        app(TurnScheduler::class)->generate($this->group, null, $this->president);

        // 1er tour prévu le 5 janvier, toujours pas versé le 10 mars : 64 jours de retard.
        $this->actingAs($this->president)->get(route('groups.show', $this->group))->assertOk()
            ->assertSee('en retard de 64 jours');

        $this->travelTo('2026-01-05');
        $this->actingAs($this->president)->get(route('groups.show', $this->group))->assertOk()
            ->assertDontSee('en retard de');
    }

    public function test_qa17_session_expiree_pendant_une_saisie_le_dit_a_la_connexion(): void
    {
        // Personne n'est connecté : la session a expiré pendant que le trésorier remplissait le formulaire.
        $response = $this->post(route('contributions.store', $this->group), [
            'membership_id' => $this->member->id, 'amount_fcfa' => 7777, 'method' => 'especes',
            'paid_on' => '2026-03-10', 'client_uuid' => (string) Str::uuid(),
        ]);

        $response->assertRedirect(route('login'));
        $this->followRedirects($response)->assertSee('Votre session a expiré')->assertSee("n'a pas été enregistrée", false);
    }

    public function test_qa17_une_simple_page_privee_n_affiche_pas_ce_message(): void
    {
        $this->followingRedirects()->get(route('dashboard'))->assertDontSee('Votre session a expiré');
    }

    public function test_qa18_la_connexion_ne_revele_pas_qu_un_numero_a_un_compte_sans_pin(): void
    {
        User::factory()->create(['phone' => '+2290196000050']); // compte sans PIN

        $this->from(route('login'))->post(route('login'), ['phone' => '0196000050', 'pin' => '135790']);
        $withoutPin = $this->pinError();
        $this->from(route('login'))->post(route('login'), ['phone' => '0196000099', 'pin' => '135790']);
        $unknown = $this->pinError();

        $this->assertNotSame('', $unknown);
        $this->assertSame($unknown, $withoutPin);
        $this->assertStringNotContainsString('pas encore de code PIN', $withoutPin);
    }

    private function pinError(): string
    {
        $errors = session('errors');

        return $errors instanceof ViewErrorBag ? $errors->first('pin') : (string) ($errors['default']['messages']['pin'][0] ?? '');
    }

    public function test_qa18_un_vrai_compte_garde_le_compteur_d_essais(): void
    {
        $user = User::factory()->create(['phone' => '+2290196000051']);
        app(PinService::class)->set($user, '135790');

        $this->from(route('login'))->post(route('login'), ['phone' => '0196000051', 'pin' => '000000'])
            ->assertSessionHasErrors(['pin']);
    }

    public function test_qa19_sans_numero_whatsapp_aucun_lien_wa_me_sans_destinataire(): void
    {
        config(['alodo.site.whatsapp' => '']);
        foreach ([route('home'), route('site.contact'), route('site.faq'), route('site.tarifs')] as $url) {
            $this->get($url)->assertOk()->assertDontSee('https://wa.me/?', false);
        }

        config(['alodo.site.whatsapp' => '22901970000']);
        $this->get(route('site.contact'))->assertSee('https://wa.me/22901970000?', false);
    }

    public function test_qa20_le_sitemap_liste_les_pages_et_robots_le_signale(): void
    {
        // SEO étape 3 : les pages fon restent hors du sitemap tant qu'elles ne sont pas traduites (Site::FON_TRANSLATED).
        $this->get(route('site.sitemap'))->assertOk()
            ->assertDontSee(url('/fon/tarifs'), false)->assertSee(url('/tarifs'), false);
        $this->get('/robots.txt')->assertOk()
            ->assertSee('Sitemap: '.route('site.sitemap'), false)->assertSee('Disallow: /groupes', false);
    }

    public function test_qa21_l_echeance_du_jour_n_est_pas_un_retard(): void
    {
        $ledger = app(MemberLedger::class);
        // Le membre a tout payé jusqu'en février. Le 5 mars, l'échéance tombe aujourd'hui.
        app(ContributionService::class)->record($this->member->fresh(), 10000, PaymentMethod::Especes, '2026-02-05', $this->president);
        // La présidente, elle, est à jour, échéance du jour comprise.
        $presidency = $this->group->memberships()->where('user_id', $this->president->id)->first();
        app(ContributionService::class)->record($presidency, 15000, PaymentMethod::Especes, '2026-02-05', $this->president);
        $this->travelTo('2026-03-05');

        $balance = $ledger->balance($this->member->fresh());
        $this->assertFalse($balance->isLate(), 'à payer aujourd\'hui, pas en retard');
        $this->assertSame(5000, $balance->dueToday());
        $this->assertSame('À payer aujourd\'hui : '.Fcfa::format(5000), $balance->summary());

        $this->actingAs($this->president)->get(route('reminders.index', $this->group))->assertOk()
            ->assertDontSee('Cotisations en retard')->assertDontSee('a un retard')->assertSee('À payer aujourd');

        // Le lendemain, c'est un retard.
        $this->travelTo('2026-03-06');
        $this->assertTrue($ledger->balance($this->member->fresh())->isLate());
    }
}
