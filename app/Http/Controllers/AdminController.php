<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administration de la plateforme (F-22) : lister les groupes, suspendre un compte,
 * consulter les indicateurs globaux.
 *
 * Moindre privilège (cahier des charges, section 4) : l'administrateur VOIT des chiffres globaux,
 * mais n'a aucun bouton pour modifier les données financières d'un groupe.
 */
class AdminController extends Controller
{
    public function dashboard(): View
    {
        $since = now()->subDays(30);

        return view('admin.dashboard', ['indicators' => [
            'Utilisateurs' => User::count(),
            'Nouveaux (30 jours)' => User::where('created_at', '>=', $since)->count(),
            'Groupes' => Group::count(),
            'Groupes actifs (30 jours)' => Operation::where('created_at', '>=', $since)->distinct()->count('group_id'),
            'Adhésions actives' => Membership::where('active', true)->count(),
            'Opérations ce mois' => Operation::where('created_at', '>=', now()->startOfMonth())->count(),
            'Abonnements en cours' => Subscription::where('status', Subscription::PAID)->whereDate('ends_on', '>=', today())->distinct()->count('group_id'),
            'Abonnements encaissés ce mois' => (int) Subscription::where('status', Subscription::PAID)->where('paid_at', '>=', now()->startOfMonth())->sum('amount_fcfa'),
            'Comptes suspendus' => User::whereNotNull('suspended_at')->count(),
        ],
            // Les actions de l'administration elles-mêmes sont tracées et visibles (F-20).
            'actions' => AuditLog::whereIn('action', ['user.suspended', 'user.reactivated'])->with('user')->latest('id')->limit(10)->get(),
        ]);
    }

    public function groups(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        return view('admin.groups', [
            'search' => $search,
            'groups' => Group::query()
                ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                ->with(['memberships' => fn ($q) => $q->where('role', Role::President)->with('user')])
                ->withCount(['memberships as active_members_count' => fn ($q) => $q->where('active', true)])
                ->withMax(['subscriptions as paid_until' => fn ($q) => $q->where('status', Subscription::PAID)], 'ends_on')
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
        ]);
    }

    public function users(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        return view('admin.users', [
            'search' => $search,
            'users' => User::query()
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%')))
                ->withCount('memberships')
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
        ]);
    }

    /** Suspendre un compte abusif (F-22), toujours avec un motif inscrit au journal. */
    public function suspend(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']], [], ['reason' => 'motif']);

        if ($user->is($request->user()) || $user->is_admin) {
            return back()->withErrors(['reason' => 'Un administrateur ne peut pas être suspendu ici.']);
        }

        $user->forceFill(['suspended_at' => now(), 'suspension_reason' => $data['reason']])->save();
        AuditLogger::record('user.suspended', $request->user(), details: ['user_id' => $user->id, 'motif' => $data['reason']]);

        return back()->with('status', $user->name.' est suspendu(e).');
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
        AuditLogger::record('user.reactivated', $request->user(), details: ['user_id' => $user->id]);

        return back()->with('status', $user->name.' peut de nouveau se connecter.');
    }
}
