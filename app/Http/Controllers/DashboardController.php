<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/** Écran d'accueil : mes groupes avec mon rôle (F-23), et mes Mutuelles. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'memberships' => $user->memberships()
                ->where('active', true)
                ->with('group.mutuelle')
                ->latest()
                ->get(),
            'mutuelles' => $user->mutuelles()->withCount('groups')->orderBy('name')->get(),
        ]);
    }
}
