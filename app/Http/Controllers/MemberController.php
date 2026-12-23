<?php

namespace App\Http\Controllers;

use App\Enums\GroupType;
use App\Enums\Role;
use App\Http\Requests\StoreMemberRequest;
use App\Models\Group;
use App\Models\Membership;
use App\Services\Commission\CommissionSchedule;
use App\Services\Ledger\DuplicateDetector;
use App\Services\Ledger\MemberLedger;
use App\Services\Members\MemberAlreadyInGroup;
use App\Services\Members\MemberService;
use App\Services\Subscriptions\SubscriptionService;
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

    public function store(StoreMemberRequest $request, Group $group, SubscriptionService $subscriptions): RedirectResponse
    {
        Gate::authorize('manageMembers', $group);

        // F-21 : offre gratuite limitée (si une limite est configurée).
        if (! $subscriptions->canAddMember($group)) {
            return back()->withInput()->withErrors(['phone' => "L'offre gratuite est limitée à ".config('alodo.subscription.free_max_members').' membres actifs. Le président peut abonner le groupe pour en ajouter.']);
        }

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

        // C-1 : le numéro avait déjà un compte Alodo, sous un autre nom. On le dit au trésorier :
        // si ce n'est pas la bonne personne, il le voit tout de suite et peut désactiver le membre.
        $status = $membership->user->name.' a été ajouté(e). Envoyez-lui son lien personnel.';
        // Un compte tout neuf porte le nom tapé : seul un compte qui existait déjà peut porter un autre nom.
        if (mb_strtolower(trim($membership->user->name)) !== mb_strtolower(trim($request->validated('name')))) {
            $status = 'Ce numéro avait déjà un compte Alodo au nom de « '.$membership->user->name.' ». '
                .'Vérifiez avec la personne que c\'est bien elle. '.$status;
        }

        return redirect()
            ->route('members.show', [$group, $membership])
            ->with('status', $status);
    }

    /** Fiche d'un membre : solde, historique, actions. Visible par les gestionnaires et par le membre lui-même. */
    public function show(Request $request, Group $group, Membership $membership, MemberLedger $ledger, DuplicateDetector $duplicates): View
    {
        $isSelf = $membership->user_id === $request->user()->id;
        abort_unless($isSelf || $request->user()->can('viewMembers', $group), 403);
        $operations = $membership->operations()->with(['reversal', 'author', 'related.reversal'])->latest('id')->get();

        return view('members.show', [
            'group' => $group,
            'membership' => $membership->load('user'),
            'balance' => $ledger->balance($membership),
            'operations' => $operations,
            // Deux saisies hors ligne de la même cotisation : signalées, jamais supprimées (specs section 7).
            'duplicates' => $duplicates->flag($operations),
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
