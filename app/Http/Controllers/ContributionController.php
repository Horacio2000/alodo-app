<?php

namespace App\Http\Controllers;

use App\Enums\OperationType;
use App\Enums\PaymentMethod;
use App\Http\Requests\StoreContributionRequest;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Services\Ledger\ContributionService;
use App\Services\Ledger\MemberLedger;
use App\Support\Fcfa;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

/** Encaisser une cotisation (F-09, F-10), le reçu (F-17), l'annulation (F-11). */
class ContributionController extends Controller
{
    public function create(Request $request, Group $group, MemberLedger $ledger): View
    {
        Gate::authorize('recordOperations', $group);

        $memberships = $group->activeMemberships()->with('user')->get()->sortBy('user.name');
        $selected = $memberships->firstWhere('id', $request->integer('membre'));

        return view('contributions.create', [
            'group' => $group,
            'memberships' => $memberships,
            'selected' => $selected,
            // Montant pré-rempli (US-03) : ce qu'il reste à payer sur la prochaine échéance.
            'suggested' => $selected ? $this->suggestedAmount($selected, $ledger) : $group->amount_fcfa,
            'methods' => PaymentMethod::cases(),
            // Nouveau à chaque affichage du formulaire : protège du double envoi.
            'clientUuid' => (string) Str::uuid(),
        ]);
    }

    public function store(StoreContributionRequest $request, Group $group, ContributionService $service): RedirectResponse
    {
        Gate::authorize('recordOperations', $group);

        $membership = $group->memberships()->findOrFail($request->validated('membership_id'));

        $operation = $service->record(
            $membership,
            (int) $request->validated('amount_fcfa'),
            PaymentMethod::from($request->validated('method')),
            $request->validated('paid_on'),
            $request->user(),
            $request->validated('client_uuid'),
        );

        return redirect()->route('operations.receipt', [$group, $operation])->with('status', 'Cotisation enregistrée.');
    }

    /** Le reçu, avec le message WhatsApp pré-rempli (F-17). */
    public function receipt(Group $group, Operation $operation, MemberLedger $ledger): View
    {
        Gate::authorize('recordOperations', $group);
        abort_unless($operation->type === OperationType::Cotisation, 404);

        $membership = $operation->membership->load('user');
        $allocation = $ledger->allocation($operation);
        $balance = $ledger->balance($membership);
        $supplement = $ledger->supplementOf($operation);
        $text = $this->receiptText($group, $operation, $supplement, $allocation, $balance->summary());

        return view('contributions.receipt', [
            'group' => $group,
            'operation' => $operation,
            'membership' => $membership,
            'allocation' => $allocation,
            'balance' => $balance,
            'text' => $text,
            'whatsappUrl' => WhatsApp::link($membership->user->phone, $text),
            'cancelled' => $operation->isCancelled(),
        ]);
    }

    public function cancel(Request $request, Group $group, Operation $operation, ContributionService $service): RedirectResponse
    {
        Gate::authorize('recordOperations', $group);

        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:500']], [], ['note' => 'motif']);

        try {
            $service->cancel($operation, $data['note'], $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['note' => $e->getMessage()]);
        }

        return redirect()
            ->route('members.show', [$group, $operation->membership_id])
            ->with('status', 'Cotisation annulée. Elle reste visible, barrée, dans l\'historique.');
    }

    private function suggestedAmount(Membership $membership, MemberLedger $ledger): int
    {
        $balance = $ledger->balance($membership);

        // En retard : on propose le retard ; sinon le reste de la prochaine échéance.
        return $balance->late() > 0 ? $balance->late() : $balance->perPeriod - $balance->paidOnNext;
    }

    private function receiptText(Group $group, Operation $operation, int $supplement, array $allocation, string $balanceSummary): string
    {
        $name = $operation->membership->user->name;
        $lines = [
            "Reçu {$group->name}",
            "{$name} a payé ".Fcfa::format($operation->amount_fcfa + $supplement).' le '.$operation->paid_on->format('d/m/Y').' ('.$operation->method->label().').',
        ];
        if ($supplement > 0) {
            // RM-26 : quand tous les membres paient la commission, le reçu détaille le supplément.
            $lines[] = 'Dont cotisation : '.Fcfa::format($operation->amount_fcfa).', supplément commission du responsable : '.Fcfa::format($supplement).'.';
        }

        if ($allocation['completed'] !== []) {
            $dates = collect($allocation['completed'])->map(fn ($d) => $d->format('d/m/Y'))->implode(', ');
            $lines[] = "Échéance(s) réglée(s) : {$dates}.";
        }
        if ($allocation['partial'] !== null) {
            $lines[] = 'Échéance du '.$allocation['partial']['due_on']->format('d/m/Y').' : reste '.Fcfa::format($allocation['partial']['remaining']).'.';
        }
        $lines[] = "Situation : {$balanceSummary}.";
        $lines[] = 'Reçu n° '.$operation->id;

        return implode("\n", $lines);
    }
}
