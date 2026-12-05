<?php

namespace App\Http\Controllers;

use App\Services\Stats\ManagerStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Écran d'accueil : mes statistiques de responsable (F-28), mes groupes avec mon rôle (F-23), mes Mutuelles. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ManagerStats $stats): View
    {
        $user = $request->user();

        return view('dashboard', [
            'memberships' => $user->memberships()
                ->where('active', true)
                ->with('group.mutuelle')
                ->latest()
                ->get(),
            'mutuelles' => $user->mutuelles()->withCount('groups')->orderBy('name')->get(),
            // F-28 : les statistiques, seulement si la personne gère au moins un groupe.
            'stats' => $stats->for($user),
        ]);
    }
}
