<?php

namespace App\Http\Controllers;

use App\Enums\Frequency;
use App\Enums\GroupType;
use App\Http\Requests\StoreGroupRequest;
use App\Models\Group;
use App\Services\Groups\GroupService;
use App\Services\Ledger\MemberLedger;
use App\Services\Ledger\SocialFundService;
use App\Services\Offline\OfflineSnapshot;
use App\Services\Subscriptions\SubscriptionService;
use App\Services\Turns\PayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Création et consultation d'un groupe (version simple de F-03). */
class GroupController extends Controller
{
    public function create(Request $request): View
    {
        return view('groups.create', [
            'types' => GroupType::cases(),
            'frequencies' => Frequency::cases(),
            'mutuelles' => $request->user()->mutuelles()->orderBy('name')->get(),
            'selectedMutuelle' => $request->integer('mutuelle') ?: null,
        ]);
    }

    public function store(StoreGroupRequest $request, GroupService $groups): RedirectResponse
    {
        $group = $groups->create($request->user(), $request->validated());

        return redirect()->route('groups.show', $group)->with('status', 'Groupe créé. Vous en êtes le président.');
    }

    public function show(Request $request, Group $group, MemberLedger $ledger, PayoutService $payouts, SocialFundService $fund, OfflineSnapshot $snapshots, SubscriptionService $subscriptions): View
    {
        Gate::authorize('view', $group);

        $user = $request->user();
        $canViewMembers = $user->can('viewMembers', $group);

        // Tableau de bord du groupe (F-15, version simple) : chaque membre et son solde calculé.
        $members = $canViewMembers
            ? $group->memberships()->with('user')->get()
                ->sortBy([['active', 'desc'], ['user.name', 'asc']])
                ->map(fn ($m) => ['membership' => $m, 'balance' => $ledger->balance($m)])
            : collect();

        $cycle = $group->currentCycle();

        return view('groups.show', [
            'members' => $members,
            'canViewMembers' => $canViewMembers,
            'canManageMembers' => $user->can('manageMembers', $group),
            'canManageTurns' => $user->can('manageTurns', $group),
            'canRecord' => $user->can('recordOperations', $group),
            'myMembership' => $group->memberships()->where('user_id', $user->id)->first(),
            // Le tour en cours : le premier dont la cagnotte n'est pas encore versée.
            'nextTurn' => $payouts->nextTurn($group),
            'turnsCount' => $cycle?->turns()->count() ?? 0,
            // Cagnotte d'un tour : cotisation × nombre total de mains actives.
            'potFcfa' => $group->amount_fcfa * (int) $group->activeMemberships()->sum('shares'),
            'group' => $group->load('mutuelle'),
            'role' => $user->roleIn($group),
            'canChangeMutuelle' => $user->can('changeMutuelle', [$group, null]),
            'mutuelles' => $user->mutuelles()->orderBy('name')->get(),
            // Caisse sociale (F-14) : son solde s'affiche sur le tableau du groupe (F-15).
            'socialFund' => $fund->enabled($group) ? $fund->balance($group) : null,
            // Pour le trésorier : les dernières données connues, gardées par le téléphone (NF-05).
            'snapshot' => $user->can('recordOperations', $group) ? $snapshots->for($group, $members) : null,
            // F-21 : le président est prévenu avant la fin de l'abonnement.
            'subscription' => $user->can('manageSubscription', $group) ? $subscriptions->status($group) : null,
        ]);
    }
}
