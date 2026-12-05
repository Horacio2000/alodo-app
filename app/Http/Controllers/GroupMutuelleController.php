<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Mutuelle;
use App\Services\Mutuelles\MutuelleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Rattacher un groupe à une Mutuelle, ou l'en détacher (RM-30). */
class GroupMutuelleController extends Controller
{
    public function update(Request $request, Group $group, MutuelleService $service): RedirectResponse
    {
        $request->validate([
            'mutuelle_id' => ['nullable', 'integer', 'exists:mutuelles,id'],
        ]);

        $target = $request->filled('mutuelle_id') ? Mutuelle::findOrFail($request->integer('mutuelle_id')) : null;

        // La policy vérifie : président du groupe + responsable des Mutuelles concernées.
        Gate::authorize('changeMutuelle', [$group, $target]);

        $service->moveGroup($group, $target, $request->user());

        return redirect()->route('groups.show', $group)->with(
            'status',
            $target ? "Groupe rattaché à « {$target->name} »." : 'Groupe détaché de sa Mutuelle.'
        );
    }
}
