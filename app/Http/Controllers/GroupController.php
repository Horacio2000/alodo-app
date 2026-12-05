<?php

namespace App\Http\Controllers;

use App\Enums\Frequency;
use App\Enums\GroupType;
use App\Http\Requests\StoreGroupRequest;
use App\Models\Group;
use App\Services\Groups\GroupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Création et consultation d'un groupe (version simple de F-03). */
class GroupController extends Controller
{
    public function create(Request $request): View
    {
        return view('groups.create', [
            'types' => GroupType::cases(),
            'frequencies' => Frequency::cases(),
            'mutuelles' => $request->user()->mutuelles()->orderBy('name')->get(),
            'selectedMutuelle' => $request->integer('mutuelle') ?: null,
        ]);
    }

    public function store(StoreGroupRequest $request, GroupService $groups): RedirectResponse
    {
        $group = $groups->create($request->user(), $request->validated());

        return redirect()->route('groups.show', $group)->with('status', 'Groupe créé. Vous en êtes le président.');
    }

    public function show(Request $request, Group $group): View
    {
        Gate::authorize('view', $group);

        $user = $request->user();

        return view('groups.show', [
            'group' => $group->load('mutuelle'),
            'role' => $user->roleIn($group),
            'canChangeMutuelle' => $user->can('changeMutuelle', [$group, null]),
            'mutuelles' => $user->mutuelles()->orderBy('name')->get(),
        ]);
    }
}
