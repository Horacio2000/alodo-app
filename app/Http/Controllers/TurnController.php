<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Services\Turns\TurnScheduler;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Ordre des tours : tirage au sort ou ordre manuel (F-07). */
class TurnController extends Controller
{
    public function edit(Group $group, TurnScheduler $scheduler): View
    {
        Gate::authorize('manageTurns', $group);

        $memberships = $group->activeMemberships()->with('user')->orderBy('id')->get();

        return view('turns.edit', [
            'group' => $group,
            'memberships' => $memberships,
            'slotCount' => $memberships->sum('shares'),
            'cycle' => $group->currentCycle()?->load('turns.membership.user'),
            'canRegenerate' => $scheduler->canRegenerate($group),
        ]);
    }

    public function store(Request $request, Group $group, TurnScheduler $scheduler): RedirectResponse
    {
        Gate::authorize('manageTurns', $group);

        $data = $request->validate([
            'mode' => ['required', 'in:tirage,manuel'],
            'order' => ['required_if:mode,manuel', 'array'],
            'order.*' => ['integer'],
        ]);

        try {
            $scheduler->generate($group, $data['mode'] === 'manuel' ? array_values($data['order']) : null, $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['order' => $e->getMessage()]);
        }

        return redirect()->route('groups.show', $group)->with('status', 'Ordre des tours enregistré.');
    }
}
