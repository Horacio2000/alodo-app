<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\SmsCredit;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Sms\SmsBudget;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Administration de la plateforme (F-22) : lister les groupes, suspendre un compte,
 * consulter les indicateurs globaux, activer ou désactiver un abonnement à la main (lot 9).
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
            'actions' => AuditLog::whereIn('action', ['user.suspended', 'user.reactivated', 'subscription.activated', 'subscription.deactivated'])->with('user')->latest('id')->limit(10)->get(),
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

    /** Lot 9 : la fiche d'un groupe, avec son abonnement et tout l'historique des paiements. */
    public function group(Group $group, SubscriptionService $subscriptions, SmsBudget $sms): View
    {
        return view('admin.group', [
            'sms' => $sms->summary($group),
            'packs' => config('alodo.sms.groups.packs'),
            'smsCredits' => SmsCredit::where('group_id', $group->id)->with('author')->latest('id')->get(),
            'group' => $group->load(['memberships' => fn ($q) => $q->where('role', Role::President)->with('user')]),
            'status' => $subscriptions->status($group),
            'price' => $subscriptions->monthlyPrice(),
            'history' => $group->subscriptions()->whereIn('status', [Subscription::PAID, Subscription::CANCELLED])
                ->with(['author', 'canceller'])->latest('id')->get(),
        ]);
    }

    /** Lot 9 : activer (ou prolonger) l'abonnement à la main, avec le montant reçu (0 si offert). */
    public function activateSubscription(Request $request, Group $group, SubscriptionService $subscriptions): RedirectResponse
    {
        $data = $request->validate([
            'months' => ['required', 'integer', 'min:1', 'max:24'],
            'amount_fcfa' => ['required', 'integer', 'min:0', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['months' => 'durée', 'amount_fcfa' => 'montant reçu', 'note' => 'note']);

        $subscription = $subscriptions->activateManually($group, (int) $data['months'], (int) $data['amount_fcfa'], $data['note'] ?? '', $request->user());

        return back()->with('status', "Abonnement actif jusqu'au ".$subscription->ends_on->format('d/m/Y').'.');
    }

    /** Lot 9 : désactiver l'abonnement en cours, toujours avec un motif inscrit au journal. */
    public function deactivateSubscription(Request $request, Group $group, SubscriptionService $subscriptions): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']], [], ['reason' => 'motif']);

        try {
            $subscriptions->deactivate($group, $data['reason'], $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('status', 'Abonnement désactivé.');
    }

    /** Lot 11 : ajouter un pack de SMS payé en Mobile Money (hors ligne), comme l'abonnement manuel. */
    public function addSmsPack(Request $request, Group $group, SmsBudget $sms): RedirectResponse
    {
        $data = $request->validate([
            'credits' => ['required', 'integer', 'min:1', 'max:5000'],
            'amount_fcfa' => ['required', 'integer', 'min:0', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['credits' => 'nombre de SMS', 'amount_fcfa' => 'montant reçu', 'note' => 'note']);

        $credit = $sms->addPack($group, (int) $data['credits'], (int) $data['amount_fcfa'], $data['note'] ?? null, $request->user());

        AuditLogger::record('sms.pack_added', $request->user(), $group->id, [
            'credits' => $credit->credits,
            'amount_fcfa' => $credit->amount_fcfa,
            'motif' => $credit->credits.' SMS ajoutés ('.$credit->reference.')',
        ]);

        return back()->with('status', $credit->credits.' SMS ajoutés au groupe.');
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

    /** Messages laissés sur la page Contact du site vitrine : les plus récents d'abord, ceux à traiter en haut. */
    public function messages(): View
    {
        return view('admin.messages', [
            'messages' => ContactMessage::query()->orderByRaw('handled_at is not null')->latest()->paginate(30),
        ]);
    }

    /** L'équipe a répondu sur WhatsApp : on range le message. */
    public function markMessageHandled(ContactMessage $message): RedirectResponse
    {
        $message->forceFill(['handled_at' => now()])->save();

        return back()->with('status', 'Message marqué comme traité.');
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
