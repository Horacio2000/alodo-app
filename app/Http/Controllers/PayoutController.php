<?php

namespace App\Http\Controllers;

use App\Enums\OperationType;
use App\Enums\PaymentMethod;
use App\Models\Group;
use App\Models\Operation;
use App\Services\Turns\PayoutService;
use App\Support\Fcfa;
use App\Support\WhatsApp;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Versement de la cagnotte au bénéficiaire du tour (F-13) et son reçu (RM-26). */
class PayoutController extends Controller
{
    public function create(Group $group, PayoutService $payouts): View
    {
        Gate::authorize('recordOperations', $group);

        $turn = $payouts->nextTurn($group);

        return view('payouts.create', [
            'group' => $group,
            'turn' => $turn,
            'turnsCount' => $group->currentCycle()?->turns()->count() ?? 0,
            'breakdown' => $turn ? $payouts->preview($turn) : null,
            'rule' => $turn ? $payouts->ruleFor($turn) : null,
            'methods' => PaymentMethod::cases(),
        ]);
    }

    public function store(Request $request, Group $group, PayoutService $payouts): RedirectResponse
    {
        Gate::authorize('recordOperations', $group);

        $data = $request->validate([
            'turn_id' => ['required', 'integer'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $turn = $payouts->nextTurn($group);
        // Le formulaire montrait un tour précis : s'il a été versé entre-temps, on n'en verse pas un autre.
        if ($turn === null || $turn->id !== (int) $data['turn_id']) {
            return redirect()->route('payouts.create', $group)->withErrors(['turn_id' => 'Ce tour a déjà été versé.']);
        }

        try {
            $payout = $payouts->payOut($turn, PaymentMethod::from($data['method']), $data['paid_on'], $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['turn_id' => $e->getMessage()]);
        }

        return redirect()->route('payouts.receipt', [$group, $payout])->with('status', 'Versement enregistré. Le tour suivant commence.');
    }

    public function receipt(Group $group, Operation $operation, PayoutService $payouts): View
    {
        Gate::authorize('recordOperations', $group);
        abort_unless($operation->type === OperationType::Versement, 404);

        $operation->load(['membership.user', 'turn.cycle']);
        $commission = Operation::where('related_id', $operation->id)->where('type', OperationType::Commission)->first();
        $gross = $group->amount_fcfa * $operation->turn->cycle->turns()->count(); // RM-06
        $name = $operation->membership->user->name;

        // RM-26 : cagnotte brute, commission, montant net. Exemple des specs, section 4.6.
        $lines = ["Versement {$group->name} - tour {$operation->turn->position}", 'Cagnotte : '.Fcfa::format($gross)];
        if ($commission) {
            $lines[] = 'Commission du responsable ('.$payouts->ruleFor($operation->turn)->shortLabel().') : '
                .Fcfa::format($commission->amount_fcfa)
                .($operation->amount_fcfa === $gross ? ', payée par les membres' : '');
        }
        $lines[] = "Montant reçu par {$name} : ".Fcfa::format($operation->amount_fcfa);
        $lines[] = 'Le '.$operation->paid_on->format('d/m/Y').' ('.$operation->method->label().'). Reçu n° '.$operation->id;
        $text = implode("\n", $lines);

        return view('payouts.receipt', [
            'group' => $group,
            'operation' => $operation,
            'text' => $text,
            'whatsappUrl' => WhatsApp::link($operation->membership->user->phone, $text),
            'next' => $payouts->nextTurn($group),
        ]);
    }
}
