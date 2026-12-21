<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Auth\PinService;
use App\Services\Commission\CommissionRule;
use App\Services\Commission\CommissionService;
use App\Services\Groups\GroupService;
use App\Services\Ledger\ContributionService;
use App\Services\Ledger\PenaltyService;
use App\Services\Ledger\SocialFundService;
use App\Services\Members\MemberService;
use App\Services\Mutuelles\MutuelleService;
use App\Services\Turns\PayoutService;
use App\Services\Turns\TurnScheduler;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration : php artisan migrate:fresh --seed
 *
 * On passe par les MÊMES services que l'application (GroupService, ContributionService...)
 * plutôt que d'écrire directement dans les tables : les données de démo respectent ainsi
 * toutes les règles métier, et le journal des actions est rempli comme en vrai.
 *
 * Connexion : numéro 01 97 00 00 01 (Afi, présidente) et code PIN de démo 135790 (lot 12).
 * Ou « Recevoir un code » : en local, le code s'affiche à l'écran et dans storage/logs/laravel.log.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $afi = User::create(['name' => 'Afi Démo', 'phone' => '+2290197000001', 'phone_verified_at' => now()]);
        // Lot 12 : un code PIN de démo, pour se connecter tout de suite en local. Jamais en production.
        app(PinService::class)->set($afi, '135790');

        $mutuelle = app(MutuelleService::class)->create($afi, [
            'name' => 'Mutuelle des commerçantes de Dantokpa',
            'description' => 'Tontines et entraide entre commerçantes du marché.',
        ]);

        // Une tontine rotative commencée il y a deux mois : il y a déjà des paiements, des retards, des pénalités.
        $start = now()->subMonths(2)->startOfMonth()->addDays(4);
        $group = app(GroupService::class)->create($afi, [
            'name' => 'Tontine du lundi',
            'type' => 'rotative',
            'amount_fcfa' => 5000,
            'frequency' => 'mensuelle',
            'starts_on' => $start->toDateString(),
            'mutuelle_id' => $mutuelle->id,
        ]);
        $group->update(['rules' => array_merge($group->rules, [
            'social_fund_enabled' => true,
            'penalties_to_social_fund' => true,
            'social_fund_fcfa' => 500,  // RM-14 : 500 FCFA par membre et par mois
        ])]);

        $members = app(MemberService::class);
        $kossi = $members->add($group, 'Kossi Démo', '+2290197000002', 1, $afi);
        $members->setRole($kossi, Role::Tresorier, $afi);
        $ama = $members->add($group, 'Ama Houngbo', '+2290197000003', 2, $afi);
        $yao = $members->add($group, 'Yao Agbo', '+2290197000004', 1, $afi);
        $members->add($group, 'Rachida Bello', '+2290197000005', 1, $afi);
        // La démo raconte un groupe dont tous les membres étaient là au départ : pas de « à rattraper » (QA-07).
        $group->memberships()->update(['joined_on' => null]);

        // Commission de 5 % prise sur la cagnotte, perçue par la présidente.
        app(CommissionService::class)->update($group->fresh(), CommissionRule::fromArray([
            'enabled' => true, 'mode' => 'percent', 'value' => 500, 'payer' => 'beneficiary',
            'beneficiary_membership_id' => $group->memberships()->where('user_id', $afi->id)->value('id'),
        ]), $afi);

        app(TurnScheduler::class)->generate($group->fresh(), null, $afi);

        // Paiements : Ama et Afi à jour, Kossi a payé en retard, Yao a payé une seule fois, Rachida rien.
        $pay = fn ($membership, int $amount, $on) => app(ContributionService::class)
            ->record($membership->fresh(), $amount, PaymentMethod::Especes, $on->toDateString(), $afi);
        $afiMembership = $group->memberships()->where('user_id', $afi->id)->first();
        foreach ([0, 1, 2] as $month) {
            $due = $start->copy()->addMonthsNoOverflow($month);
            if ($due->isFuture()) {
                break;
            }
            $pay($afiMembership, 5000, $due);
            $pay($ama, 10000, $due);
            if ($due->copy()->addDays(10)->isPast()) {
                $pay($kossi, 5000, $due->copy()->addDays(10)); // 10 jours après l'échéance : trop tard
            }
        }
        $pay($yao, 5000, $start);

        // La première cagnotte a été versée.
        $payouts = app(PayoutService::class);
        $payouts->payOut($payouts->nextTurn($group->fresh()), PaymentMethod::MomoHorsApp, $start->toDateString(), $afi);

        // RM-09 : on retient désormais le retard du bénéficiaire sur sa cagnotte. Activé APRÈS le premier
        // versement : le tirage est au hasard, et si Rachida (qui n'a rien payé) recevait ce premier tour,
        // la retenue réglerait son retard et la démo n'aurait plus de membre en retard à relancer.
        $group->update(['rules' => array_merge($group->fresh()->rules, ['withhold_arrears' => true])]);

        // Le calcul de nuit, comme s'il avait tourné chaque jour.
        app(PenaltyService::class)->applyAutomatic();

        $fund = app(SocialFundService::class);
        $fund->deposit($group->fresh(), $ama, 2000, PaymentMethod::Especes, $start->toDateString(), 'Contribution', $afi);
        $fund->deposit($group->fresh(), $afiMembership, 2000, PaymentMethod::Especes, $start->toDateString(), 'Contribution', $afi);

        // Abonnement payé il y a 25 jours, qui se termine dans 5 jours : on voit l'alerte au président (F-21).
        Subscription::create([
            'group_id' => $group->id, 'months' => 1, 'amount_fcfa' => 2000, 'phone' => $afi->phone,
            'status' => Subscription::PAID, 'reference' => 'ABO-DEMO', 'provider' => 'simulation',
            'starts_on' => today()->subDays(25), 'ends_on' => today()->addDays(5), 'paid_at' => now()->subDays(25),
            'created_by' => $afi->id,
        ]);

        // Afi est aussi administratrice de la plateforme (F-22), pour voir l'espace /admin.
        $afi->forceFill(['is_admin' => true])->save();

        // Un second groupe, une association, pour voir plusieurs groupes sur l'accueil (F-23).
        app(GroupService::class)->create($afi, [
            'name' => 'Association des parents',
            'type' => 'association',
            'amount_fcfa' => 1000,
            'frequency' => 'mensuelle',
            'starts_on' => now()->startOfMonth()->toDateString(),
        ]);
    }
}
