<?php

namespace App\Http\Controllers;

use App\Enums\OperationType;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Services\Ledger\PenaltyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/** Pénalités ajoutées ou annulées à la main par le trésorier (F-12, RM-12). */
class PenaltyController extends Controller
{
    public function store(Request $request, Group $group, Membership $membership, PenaltyService $penalties): RedirectResponse
    {
        Gate::authorize('recordOperations', $group);

        $data = $request->validate([
            'amount_fcfa' => ['required', 'integer', 'min:1', 'max:10000000'],
            'note' => ['required', 'string', 'min:3', 'max:500'],
        ], [], ['amount_fcfa' => 'montant', 'note' => 'motif']);

        try {
            $penalties->add($membership, (int) $data['amount_fcfa'], $data['note'], $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['penalty' => $e->getMessage()]);
        }

        return back()->with('status', 'Pénalité ajoutée.');
    }

    public function cancel(Request $request, Group $group, Operation $operation, PenaltyService $penalties): RedirectResponse
    {
        Gate::authorize('recordOperations', $group);
        abort_unless($operation->type === OperationType::Penalite, 404);

        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:500']], [], ['note' => 'motif']);

        try {
            $penalties->cancel($operation, $data['note'], $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['penalty' => $e->getMessage()]);
        }

        return back()->with('status', 'Pénalité annulée. Elle reste visible, barrée, dans l\'historique.');
    }
}
