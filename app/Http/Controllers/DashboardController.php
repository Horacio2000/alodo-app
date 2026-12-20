<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Services\Stats\ManagerStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Écran d'accueil : mes statistiques de responsable (F-28), mes groupes avec mon rôle (F-23), mes Mutuelles. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ManagerStats $stats): View
    {
        $user = $request->user();

        $memberships = $user->memberships()
            ->where('active', true)
            ->with('group.mutuelle')
            ->latest()
            ->get();
        $mutuelles = $user->mutuelles()->withCount('groups')->orderBy('name')->get();

        return view('dashboard', [
            'memberships' => $memberships,
            'mutuelles' => $mutuelles,
            // F-28 : les statistiques, seulement si la personne gère au moins un groupe.
            'stats' => $stats->for($user),
            'firstSteps' => $this->firstSteps($memberships, $mutuelles, $user->mutuelle_hint_dismissed_at !== null),
        ]);
    }

    /**
     * Lot 13 : quel conseil « Premiers pas » afficher ? La Mutuelle est conseillée, jamais imposée (RM-30).
     *
     * - "debut"           : ni groupe ni Mutuelle, on propose les deux étapes dans l'ordre ;
     * - "mutuelle_vide"   : une Mutuelle mais aucun groupe, on propose d'y créer le premier groupe ;
     * - "conseil_mutuelle": présidente de groupes sans Mutuelle, petit conseil qu'on peut fermer ;
     * - null              : rien à dire.
     */
    private function firstSteps($memberships, $mutuelles, bool $hintDismissed): ?string
    {
        if ($memberships->isEmpty()) {
            return $mutuelles->isEmpty() ? 'debut' : 'mutuelle_vide';
        }

        // Seul un président peut rattacher son groupe à une Mutuelle : le conseil ne concerne que lui.
        $presides = $memberships->contains(fn ($m) => $m->role === Role::President);

        return $mutuelles->isEmpty() && $presides && ! $hintDismissed ? 'conseil_mutuelle' : null;
    }

    /** Fermer le conseil « Rassemblez vos groupes sous une Mutuelle » : il ne reviendra plus. */
    public function dismissMutuelleHint(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['mutuelle_hint_dismissed_at' => now()])->save();

        return redirect()->route('dashboard');
    }
}
