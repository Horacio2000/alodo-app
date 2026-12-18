<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\SmsCredit;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Sms\SmsSender;
use App\Services\Subscriptions\SubscriptionService;
use App\Support\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

/** Lot 11 : rappels au groupe WhatsApp, SMS des groupes (quota, packs, plafond). */
class SmsBudgetTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsSender $sms;

    private User $tresorier;

    private User $admin;

    private Group $group;

    private Membership $kossi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10');
        config(['alodo.sms.groups.included_per_month' => 2, 'alodo.sms.groups.max_per_month' => 3]);

        $this->sms = new FakeSmsSender;
        $this->app->instance(SmsSender::class, $this->sms);

        $this->group = Group::factory()->create([
            'name' => 'Tontine du lundi',
            'amount_fcfa' => 5000,
            'starts_on' => '2026-01-05',
            'rules' => ['penalty_fcfa' => 0, 'grace_days' => 3, 'social_fund_enabled' => false, 'commission' => ['enabled' => false]],
        ]);
        $this->joinGroup(User::factory()->create(), $this->group, Role::President);
        $this->tresorier = User::factory()->create();
        $this->joinGroup($this->tresorier, $this->group, Role::Tresorier);
        // Personne n'a rien payé depuis janvier : les 3 membres sont en retard.
        $this->kossi = $this->joinGroup(User::factory()->create(['name' => 'Kossi', 'phone' => '+2290196000001']), $this->group);

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    private function subscribe(): void
    {
        app(SubscriptionService::class)->activateManually($this->group, 1, 2000, 'test', $this->admin);
    }

    private function sendSms()
    {
        return $this->actingAs($this->tresorier)
            ->from(route('reminders.index', $this->group))
            ->post(route('reminders.sms', [$this->group, $this->kossi]));
    }

    public function test_le_rappel_au_groupe_whatsapp_ne_montre_ni_noms_ni_montants(): void
    {
        $response = $this->actingAs($this->tresorier)->get(route('reminders.index', $this->group))->assertOk();

        $message = "Petit rappel du groupe « Tontine du lundi » : pensez à vos cotisations.\n"
            ."3 membres ont un retard.\nVotre montant exact est dans votre lien Alodo personnel. Merci à tous !";
        $response->assertSee(WhatsApp::share($message), false);
        $this->assertStringNotContainsString('Kossi', $message);
    }

    public function test_offre_gratuite_aucun_sms(): void
    {
        $this->actingAs($this->tresorier)->get(route('reminders.index', $this->group))
            ->assertSee('réservés aux groupes abonnés')
            ->assertDontSee('Envoyer par SMS');

        $this->sendSms()->assertSessionHasErrors('sms');
        $this->assertEmpty($this->sms->sent);
    }

    public function test_quota_inclus_puis_packs_puis_plafond(): void
    {
        $this->subscribe();

        // 2 SMS inclus ce mois-ci.
        $this->sendSms()->assertSessionHas('status');
        $this->sendSms()->assertSessionHas('status');
        $this->assertSame(2, SmsMessage::where('source', SmsMessage::SOURCE_INCLUDED)->count());
        $this->assertStringContainsString('Bonjour Kossi', $this->sms->sent[0]['message']);

        // Quota épuisé, pas de pack : refusé.
        $this->sendSms()->assertSessionHasErrors('sms');
        $this->assertCount(2, $this->sms->sent);

        // L'administrateur ajoute un pack payé en Mobile Money.
        $this->actingAs($this->admin)->post(route('admin.groups.sms.add', $this->group), ['credits' => 50, 'amount_fcfa' => 1500])
            ->assertSessionHas('status');
        $this->assertSame(50, (int) SmsCredit::sum('credits'));

        $this->sendSms()->assertSessionHas('status');
        $this->assertSame(1, SmsMessage::where('source', SmsMessage::SOURCE_PACK)->count());

        // Plafond de 3 SMS par mois atteint, même avec 49 crédits restants.
        $this->sendSms()->assertSessionHasErrors(['sms' => 'Plafond de 3 SMS atteint ce mois-ci. Utilisez WhatsApp jusqu\'au mois prochain.']);
        $this->assertCount(3, $this->sms->sent);

        // Le mois suivant : le quota inclus revient (l'abonnement d'un mois court jusqu'au 9 avril).
        $this->travelTo('2026-04-02');
        $this->sendSms()->assertSessionHas('status');
        $this->assertSame(3, SmsMessage::where('source', SmsMessage::SOURCE_INCLUDED)->count());
    }

    public function test_seuls_les_tresoriers_et_presidents_envoient_des_sms(): void
    {
        $this->subscribe();
        $membre = $this->kossi->user;

        $this->actingAs($membre)->post(route('reminders.sms', [$this->group, $this->kossi]))->assertForbidden();
    }

    public function test_seul_l_admin_ajoute_des_packs(): void
    {
        $this->actingAs($this->tresorier)->post(route('admin.groups.sms.add', $this->group), ['credits' => 50, 'amount_fcfa' => 0])
            ->assertForbidden();
        $this->assertSame(0, SmsCredit::count());
    }

    public function test_la_page_abonnement_affiche_le_quota_et_les_packs(): void
    {
        $this->subscribe();
        config(['alodo.site.whatsapp' => '22990000000']);
        $president = $this->group->president();

        $this->actingAs($president)->get(route('subscription.show', $this->group))
            ->assertOk()
            ->assertSee('SMS du groupe')
            ->assertSee('50 SMS')
            ->assertSee('https://wa.me/22990000000?text=', false);
    }
}
