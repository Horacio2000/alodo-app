<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * QA-04 et QA-05 : tout ce que voit l'utilisateur est en français.
 * - les pages d'erreur (404, 403, 419, 429, 500, 503) ;
 * - les messages d'erreur des formulaires, sans mot anglais ni nom technique (paid_on, client_uuid…).
 */
class FrenchMessagesTest extends TestCase
{
    use RefreshDatabase;

    /** Mots qui trahissent un message non traduit. */
    private const ENGLISH = ['The ', ' field', ' must ', 'today', 'tomorrow', 'validation.', 'Not Found', 'Forbidden', 'Server Error', 'Page Expired', 'Too Many'];

    private function assertFrench(string $text, string $context): void
    {
        foreach (self::ENGLISH as $word) {
            $this->assertStringNotContainsString($word, $text, "« {$word} » dans : {$context}");
        }
        // Un nom de champ technique (avec un tiret bas) ne doit jamais apparaître dans un message.
        $this->assertDoesNotMatchRegularExpression('/\b[a-z]+_[a-z_]+\b/', $text, "nom technique dans : {$context}");
    }

    /** Les messages d'erreur rangés dans la session après l'envoi d'un formulaire. */
    private function errorsOf($response): array
    {
        $errors = session('errors');

        return $errors instanceof ViewErrorBag ? $errors->all() : Arr::flatten((array) $errors);
    }

    public function test_la_page_404_est_en_francais_avec_un_lien_de_retour(): void
    {
        $this->get('/page-qui-nexiste-pas')->assertNotFound()
            ->assertSee('lang="fr"', false)->assertSee('Page introuvable')->assertSee('href="'.url('/').'"', false);
    }

    public function test_la_page_403_est_en_francais(): void
    {
        $group = Group::factory()->create();
        $this->actingAs(User::factory()->create())->get(route('groups.show', $group))
            ->assertForbidden()->assertSee('lang="fr"', false)->assertSee('Accès refusé')->assertSee(route('dashboard'), false);
    }

    public function test_toutes_les_pages_d_erreur_sont_en_francais(): void
    {
        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $html = view('errors.'.$code)->render();
            $this->assertStringContainsString('lang="fr"', $html, (string) $code);
            $this->assertFrench(strip_tags($html), 'page '.$code);
        }
        $this->assertStringContainsString('Reconnectez-vous', view('errors.419')->render());
    }

    public function test_chaque_regle_de_validation_a_son_message_francais(): void
    {
        // Toutes les règles utilisées dans Alodo, avec une valeur qui les fait échouer.
        $cases = [
            'required' => [null], 'email' => ['pas-un-email'], 'integer' => ['abc'], 'numeric' => ['abc'], 'string' => [['x']],
            'array' => ['x'], 'boolean' => ['peut-être'], 'date' => ['hier'], 'date_format:Y-m-d' => ['01/02/2026'],
            'before_or_equal:today' => ['2999-01-01'], 'after_or_equal:today' => ['2000-01-01'], 'in:a,b' => ['c'], 'uuid' => ['x'],
            'digits:6' => ['12'], 'min:3' => ['a'], 'max:2' => ['abc'], 'regex:/^\d+$/' => ['abc'], 'confirmed' => ['a'], 'size:2' => ['abc'],
            'between:1,2' => ['abc'], 'lowercase' => ['ABC'], 'url' => ['pas une url'], 'image' => ['x'], 'mimes:pdf' => ['x'], 'file' => ['x'],
        ];
        foreach ($cases as $rule => [$value]) {
            // Les règles de date s'appliquent dans Alodo aux champs paid_on et starts_on.
            $field = str_contains($rule, 'today') ? 'paid_on' : 'nom';
            $message = Validator::make([$field => $value], [$field => $rule])->errors()->first($field);
            $this->assertNotSame('', $message, $rule);
            $this->assertFrench($message, $rule);
        }
    }

    public function test_les_formulaires_renvoient_des_erreurs_lisibles(): void
    {
        $this->travelTo('2026-03-10');
        $president = User::factory()->create();
        $group = Group::factory()->create(['starts_on' => '2026-01-05', 'rules' => ['social_fund_enabled' => true, 'commission' => ['enabled' => false]]]);
        $this->joinGroup($president, $group, Role::President);
        $member = $this->joinGroup(User::factory()->create(), $group);

        $forms = [
            ['put', route('profile.update'), ['name' => 'A', 'email' => 'pas-un-email']],
            ['put', route('rules.update', $group), ['grace_days' => -1]],
            ['post', route('groups.store'), ['name' => 'G', 'type' => 'x', 'amount_fcfa' => -1, 'frequency' => 'x', 'starts_on' => '2000-01-01']],
            ['post', route('members.store', $group), ['name' => '', 'phone' => '12', 'shares' => 0]],
            ['post', route('contributions.store', $group), ['amount_fcfa' => 'abc', 'paid_on' => '2999-01-01']],
            ['post', route('payouts.store', $group), ['paid_on' => '2999-01-01']],
            ['post', route('social-fund.deposit', $group), ['amount_fcfa' => 0]],
            ['post', route('social-fund.withdraw', $group), []],
            ['post', route('social-fund.contributions', $group), []],
            ['put', route('commission.update', $group), ['enabled' => 1, 'mode' => 'x']],
            ['post', route('penalties.store', [$group, $member]), ['amount_fcfa' => 0]],
            ['post', route('turns.swap', $group), []],
            ['post', route('mutuelles.store'), ['name' => '']],
            ['put', route('pin.update'), ['pin' => '12']],
        ];
        foreach ($forms as [$method, $url, $data]) {
            $messages = $this->errorsOf($this->actingAs($president)->{$method}($url, $data));
            $this->assertNotEmpty($messages, "pas d'erreur pour {$url}");
            foreach ($messages as $message) {
                $this->assertFrench($message, $url);
            }
        }
    }

    public function test_formulaires_publics(): void
    {
        foreach ([[route('site.contact.store'), ['phone' => 'x']], [route('register'), ['phone' => '1', 'email' => 'x']], [route('login'), []]] as [$url, $data]) {
            $messages = $this->errorsOf($this->post($url, $data));
            $this->assertNotEmpty($messages, "pas d'erreur pour {$url}");
            foreach ($messages as $message) {
                $this->assertFrench($message, $url);
            }
        }
    }
}
