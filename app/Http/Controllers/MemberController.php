<?php

namespace App\Http\Controllers;

use App\Enums\GroupType;
use App\Enums\Role;
use App\Http\Requests\StoreMemberRequest;
use App\Models\Group;
use App\Models\Membership;
use App\Services\Commission\CommissionSchedule;
use App\Services\Ledger\MemberLedger;
use App\Services\Members\MemberAlreadyInGroup;
use App\Services\Members\MemberService;
use App\Support\Phone;
use App\Support\WhatsApp;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Les membres d'un groupe (F-05, F-06) et leur lien personnel (F-02, US-02). */
class MemberController extends Controller
{
    public function __construct(private MemberService $members) {}

    public function create(Group $group): View
    {
        Gate::authorize('manageMembers', $group);

        return view('members.create', ['group' => $group]);
    }

    public function store(StoreMemberRequest $request, Group $group): RedirectResponse
    {
        Gate::authorize('manageMembers', $group);

        try {
            $membership = $this->members->add(
                $group,
                $request->validated('name'),
                Phone::normalize($request->validated('phone')),
                (int) $request->validated('shares'),
                $request->user(),
            );
        } catch (MemberAlreadyInGroup $e) {
            return back()->withInput()->withErrors(['phone' => $e->getMessage()]);
        }

        return redirect()
            ->route('members.show', [$group, $membership])
            ->with('status', $membership->user->name.' a été ajouté(e). Envoyez-lui son lien personnel.');
    }

    /** Fiche d'un membre : solde, historique, actions. Visible par les gestionnaires et par le membre lui-même. */
    public function show(Request $request, Group $group, Membership $membership, MemberLedger $ledger): View
    {
        $isSelf = $membership->user_id === $request->user()->id;
        abort_unless($isSelf || $request->user()->can('viewMembers', $group), 403);

        return view('members.show', [
            'group' => $group,
            'membership' => $membership->load('user'),
            'balance' => $ledger->balance($membership),
            'operations' => $membership->operations()->with(['reversal', 'author', 'related.reversal'])->latest('id')->get(),
            'turns' => $membership->turns()->orderBy('position')->get(),
            'canManage' => $request->user()->can('manageMembers', $group),
            'canAssignRoles' => $request->user()->can('assignRoles', $group),
            'canRecord' => $request->user()->can('recordOperations', $group),
            'sharesLocked' => $group->currentCycle() !== null,
        ]);
    }

    public function update(Request $request, Group $group, Membership $membership): RedirectResponse
    {
        Gate::authorize('manageMembers', $group);

        $data = $request->validate([
            'shares' => ['required', 'integer', 'min:1', 'max:10'],
            'role' => ['nullable', Rule::enum(Role::class)->only([Role::Tresorier, Role::Membre])],
        ]);

        try {
            $this->members->updateShares($membership, (int) $data['shares'], $request->user());

            if (isset($data['role']) && $data['role'] !== $membership->role->value) {
                Gate::authorize('assignRoles', $group); // F-06 : président seulement
                $this->members->setRole($membership, Role::from($data['role']), $request->user());
            }
        } catch (DomainException $e) {
            return back()->withErrors(['membership' => $e->getMessage()]);
        }

        return back()->with('status', 'Membre mis à jour.');
    }

    public function toggleActive(Request $request, Group $group, Membership $membership): RedirectResponse
    {
        Gate::authorize('manageMembers', $group);

        try {
            $this->members->setActive($membership, ! $membership->active, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['membership' => $e->getMessage()]);
        }

        return back()->with('status', $membership->active ? 'Membre réactivé.' : 'Membre désactivé. Son historique est conservé.');
    }

    /** "Envoyer sur WhatsApp" : un nouveau lien est créé puis WhatsApp s'ouvre avec le message prêt. */
    public function sendLink(Request $request, Group $group, Membership $membership, CommissionSchedule $commissions): RedirectResponse
    {
        Gate::authorize('manageMembers', $group);
        abort_unless($membership->active, 422, 'Ce membre est désactivé.');

        $url = $this->members->issueAccessLink($membership, $request->user());
        $text = "Bonjour {$membership->user->name}, voici votre lien personnel pour suivre vos cotisations du groupe « {$group->name} » sur Alodo : {$url}\nNe le partagez pas.";
        if ($group->type === GroupType::Rotative) {
            // RM-25 : la commission est rappelée dans le message d'invitation.
            $text .= "\nCommission du responsable : ".$commissions->current($group)->describe($group->amount_fcfa).'.';
        }

        return redirect()->away(WhatsApp::link($membership->user->phone, $text));
    }

    public function revokeLink(Request $request, Group $group, Membership $membership): RedirectResponse
    {
        Gate::authorize('manageMembers', $group);
        $this->members->revokeAccessLink($membership, $request->user());

        return back()->with('status', 'Lien personnel désactivé.');
    }
}
