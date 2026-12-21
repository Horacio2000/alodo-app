<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Group;
use App\Models\Operation;
use App\Services\Ledger\SocialFundService;
use App\Support\PaymentDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

/** La caisse sociale (F-14) : solde, entrées, sorties avec motif. */
class SocialFundController extends Controller
{
    public function __construct(private SocialFundService $fund) {}

    public function show(Request $request, Group $group): View
    {
        Gate::authorize('view', $group);
        abort_unless($this->fund->enabled($group), 404);

        return view('social-fund.show', [
            'group' => $group,
            'balance' => $this->fund->balance($group),
            'movements' => $this->fund->movements($group),
            'canRecord' => $request->user()->can('recordOperations', $group),
            'memberships' => $group->activeMemberships()->with('user')->get()->sortBy('user.name'),
            'methods' => PaymentMethod::cases(),
            'reasons' => SocialFundService::REASONS,
            'receivesPenalties' => $this->fund->receivesPenalties($group),
            // RM-14 : la contribution de la période en cours, membre par membre.
            'contribution' => $this->fund->contribution($group),
            'period' => $this->fund->currentPeriod($group),
            'contributors' => $this->fund->contributionStatus($group),
        ]);
    }

    public function deposit(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('recordOperations', $group);

        $data = $request->validate([
            'membership_id' => ['nullable', 'integer', Rule::exists('memberships', 'id')->where('group_id', $group->id)],
            'amount_fcfa' => ['required', 'integer', 'min:1', 'max:100000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_on' => PaymentDate::rules($group), // QA-06
            'note' => ['nullable', 'string', 'max:500'],
        ], PaymentDate::messages($group), ['membership_id' => 'membre', 'amount_fcfa' => 'montant', 'paid_on' => 'date', 'note' => 'motif']);

        return $this->attempt(fn () => $this->fund->deposit(
            $group,
            isset($data['membership_id']) ? $group->memberships()->find($data['membership_id']) : null,
            (int) $data['amount_fcfa'],
            PaymentMethod::from($data['method']),
            $data['paid_on'],
            $data['note'] ?? '',
            $request->user(),
        ), 'Entrée enregistrée.', 'entree');
    }

    /** RM-14 : encaisser la contribution de la période pour les membres cochés. */
    public function contributions(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('recordOperations', $group);

        $data = $request->validate([
            'memberships' => ['required', 'array', 'min:1'],
            'memberships.*' => ['integer'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_on' => PaymentDate::rules($group), // QA-06
        ], ['memberships.required' => 'Cochez au moins un membre.'] + PaymentDate::messages($group), ['paid_on' => 'date']);

        try {
            $count = $this->fund->collectContributions(
                $group,
                array_map('intval', $data['memberships']),
                PaymentMethod::from($data['method']),
                $data['paid_on'],
                $request->user(),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['contributions' => $e->getMessage()]);
        }

        return back()->with('status', "{$count} contribution(s) enregistrée(s).");
    }

    public function withdraw(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('recordOperations', $group);

        $data = $request->validate([
            'membership_id' => ['required', 'integer', Rule::exists('memberships', 'id')->where('group_id', $group->id)],
            'amount_fcfa' => ['required', 'integer', 'min:1', 'max:100000000'],
            'reason' => ['required', Rule::in(array_keys(SocialFundService::REASONS))],
            'details' => ['nullable', 'string', 'max:500'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_on' => PaymentDate::rules($group), // QA-06
        ], PaymentDate::messages($group), ['membership_id' => 'bénéficiaire', 'amount_fcfa' => 'montant', 'reason' => 'motif', 'paid_on' => 'date']);

        return $this->attempt(fn () => $this->fund->withdraw(
            $group,
            $group->memberships()->findOrFail($data['membership_id']),
            (int) $data['amount_fcfa'],
            $data['reason'],
            $data['details'] ?? '',
            PaymentMethod::from($data['method']),
            $data['paid_on'],
            $request->user(),
        ), 'Sortie enregistrée.', 'sortie');
    }

    public function cancel(Request $request, Group $group, Operation $operation): RedirectResponse
    {
        Gate::authorize('recordOperations', $group);

        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:500']], [], ['note' => 'motif']);

        return $this->attempt(fn () => $this->fund->cancel($operation, $data['note'], $request->user()),
            'Opération annulée. Elle reste visible, barrée.', 'annulation');
    }

    /** Lance l'action ; si une règle métier la refuse, on revient au formulaire avec le message. */
    private function attempt(callable $action, string $success, string $errorKey): RedirectResponse
    {
        try {
            $action();
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors([$errorKey => $e->getMessage()]);
        }

        return back()->with('status', $success);
    }
}
