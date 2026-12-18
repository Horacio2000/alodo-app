<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Group;
use App\Models\User;
use App\Notifications\LateMembersDigest;
use App\Notifications\SubscriptionEndingSoon;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Lot 11 : notifications dans l'app (cloche) et sur le téléphone (push PWA). */
class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private User $tresorier;

    private User $membre;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10');
        $this->group = Group::factory()->create([
            'name' => 'Tontine du lundi',
            'amount_fcfa' => 5000,
            'starts_on' => '2026-01-05',
            'rules' => ['penalty_fcfa' => 0, 'grace_days' => 3, 'social_fund_enabled' => false, 'commission' => ['enabled' => false]],
        ]);
        $this->president = User::factory()->create();
        $this->joinGroup($this->president, $this->group, Role::President);
        $this->tresorier = User::factory()->create();
        $this->joinGroup($this->tresorier, $this->group, Role::Tresorier);
        $this->membre = User::factory()->create(['name' => 'Kossi']);
        $this->joinGroup($this->membre, $this->group);
    }

    public function test_le_resume_des_retards_va_au_president_et_au_tresorier_seulement(): void
    {
        Notification::fake();

        $this->artisan('alodo:notifications')->assertSuccessful();

        Notification::assertSentTo([$this->president, $this->tresorier], LateMembersDigest::class);
        Notification::assertNotSentTo($this->membre, LateMembersDigest::class);
    }

    public function test_la_cloche_affiche_les_non_lues_puis_les_marque_lues(): void
    {
        $this->artisan('alodo:notifications');

        $this->actingAs($this->tresorier)->get(route('dashboard'))->assertSee('1 non lues');

        $this->actingAs($this->tresorier)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Tontine du lundi')
            ->assertSee(route('reminders.index', $this->group), false);

        $this->assertSame(0, $this->tresorier->unreadNotifications()->count());
    }

    public function test_alerte_de_fin_d_abonnement_7_jours_avant(): void
    {
        $admin = User::factory()->create();
        app(SubscriptionService::class)->activateManually($this->group, 1, 2000, 'test', $admin);
        $endsOn = app(SubscriptionService::class)->paidUntil($this->group);

        Notification::fake();
        $this->travelTo($endsOn->subDays(7));
        $this->artisan('alodo:notifications');
        Notification::assertSentTo($this->president, SubscriptionEndingSoon::class, fn ($n) => $n->daysLeft === 7);
        Notification::assertNotSentTo($this->tresorier, SubscriptionEndingSoon::class);

        // 5 jours avant : pas d'alerte (seulement à 7, 3, 1 et 0 jour).
        Notification::fake();
        $this->travelTo($endsOn->subDays(5));
        $this->artisan('alodo:notifications');
        Notification::assertNotSentTo($this->president, SubscriptionEndingSoon::class);
    }

    public function test_un_telephone_peut_s_abonner_aux_notifications_push(): void
    {
        $subscription = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123',
            'keys' => ['p256dh' => 'BPublicKeyExample', 'auth' => 'authSecret'],
        ];

        $this->actingAs($this->president)->postJson(route('notifications.push.subscribe'), $subscription)->assertNoContent();
        // Le même téléphone qui se réabonne ne crée pas de doublon.
        $this->actingAs($this->president)->postJson(route('notifications.push.subscribe'), $subscription)->assertNoContent();
        $this->assertSame(1, $this->president->pushSubscriptions()->count());

        $this->actingAs($this->president)->delete(route('notifications.push.unsubscribe'))->assertRedirect();
        $this->assertSame(0, $this->president->pushSubscriptions()->count());
    }

    public function test_une_adresse_push_non_https_est_refusee(): void
    {
        $this->actingAs($this->president)->postJson(route('notifications.push.subscribe'), [
            'endpoint' => 'http://exemple.test/push',
            'keys' => ['p256dh' => 'x', 'auth' => 'y'],
        ])->assertUnprocessable();
    }

    public function test_le_bouton_push_n_apparait_que_si_les_cles_vapid_existent(): void
    {
        config(['services.webpush.public_key' => null, 'services.webpush.private_key' => null]);
        $this->actingAs($this->president)->get(route('notifications.index'))->assertDontSee('Activer les notifications');

        config(['services.webpush.public_key' => 'BCle', 'services.webpush.private_key' => 'secret']);
        $this->actingAs($this->president)->get(route('notifications.index'))->assertSee('Activer les notifications');
    }
}
