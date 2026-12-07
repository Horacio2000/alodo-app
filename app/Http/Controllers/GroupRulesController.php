<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Les règles du groupe que le président ajuste (niveau 3, specs 4.2) :
 * pénalité de retard (RM-10), délai de grâce, caisse sociale (F-14) et destination des pénalités (RM-13),
 * contribution à la caisse sociale (RM-14), retenue sur la cagnotte d'un bénéficiaire en retard (RM-09).
 */
class GroupRulesController extends Controller
{
    public function edit(Group $group): View
    {
        Gate::authorize('updateRules', $group);

        $kind = match (true) {
            (int) $group->rule('penalty_percent', 0) > 0 => 'percent',
            (int) $group->rule('penalty_fcfa', 0) > 0 => 'fixed',
            default => 'none',
        };

        return view('groups.rules', ['group' => $group, 'kind' => $kind]);
    }

    public function update(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('updateRules', $group);

        $data = $request->validate([
            'penalty_kind' => ['required', Rule::in(['none', 'fixed', 'percent'])],
            'penalty_fcfa' => ['exclude_unless:penalty_kind,fixed', 'required', 'integer', 'min:1', 'max:1000000'],
            'penalty_percent' => ['exclude_unless:penalty_kind,percent', 'required', 'integer', 'min:1', 'max:100'],
            'grace_days' => ['required', 'integer', 'min:0', 'max:60'],
            'social_fund_enabled' => ['boolean'],
            'penalties_to_social_fund' => ['boolean'],
            'social_fund_fcfa' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'withhold_arrears' => ['boolean'],
        ], [], [
            'social_fund_fcfa' => 'contribution à la caisse sociale',
            'penalty_fcfa' => 'montant de la pénalité',
            'penalty_percent' => 'pourcentage',
            'grace_days' => 'délai de grâce',
        ]);

        $old = $group->rules ?? [];
        $socialFund = $request->boolean('social_fund_enabled');
        $new = array_merge($old, [
            'penalty_fcfa' => $data['penalty_kind'] === 'fixed' ? (int) $data['penalty_fcfa'] : 0,
            'penalty_percent' => $data['penalty_kind'] === 'percent' ? (int) $data['penalty_percent'] : 0,
            'grace_days' => (int) $data['grace_days'],
            'social_fund_enabled' => $socialFund,
            // Sans caisse sociale, les pénalités vont forcément dans la caisse générale.
            'penalties_to_social_fund' => $socialFund && $request->boolean('penalties_to_social_fund'),
            // RM-14 : 0 = pas de contribution fixe (seulement des entrées libres).
            'social_fund_fcfa' => $socialFund ? (int) ($data['social_fund_fcfa'] ?? 0) : 0,
            'withhold_arrears' => $request->boolean('withhold_arrears'),
        ]);

        $keys = ['penalty_fcfa', 'penalty_percent', 'grace_days', 'social_fund_enabled', 'penalties_to_social_fund', 'social_fund_fcfa', 'withhold_arrears'];
        $changed = array_filter($keys, fn ($k) => ($old[$k] ?? null) !== $new[$k]);

        if ($changed !== []) {
            $group->update(['rules' => $new]);
            AuditLogger::record('rules.updated', $request->user(), $group->id, [
                'avant' => array_intersect_key($old, array_flip($changed)),
                'apres' => array_intersect_key($new, array_flip($changed)),
            ]);
        }

        return redirect()->route('groups.show', $group)->with('status', $changed ? 'Règles enregistrées.' : 'Aucun changement.');
    }
}
