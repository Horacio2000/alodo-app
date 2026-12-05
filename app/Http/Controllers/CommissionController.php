<?php

namespace App\Http\Controllers;

use App\Enums\GroupType;
use App\Enums\Role;
use App\Models\Group;
use App\Services\Commission\CommissionRule;
use App\Services\Commission\CommissionSchedule;
use App\Services\Commission\CommissionService;
use App\Support\WhatsApp;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** La commission du responsable (F-25, RM-23 à RM-27). */
class CommissionController extends Controller
{
    public function edit(Group $group, CommissionSchedule $schedule): View
    {
        Gate::authorize('updateCommission', $group);
        abort_unless($group->type === GroupType::Rotative, 404);

        $totalShares = $group->currentCycle()?->turns()->count() ?: (int) $group->activeMemberships()->sum('shares');

        return view('commission.edit', [
            'group' => $group,
            'rule' => CommissionRule::fromArray($group->rule('commission')),
            'receivers' => $group->activeMemberships()->with('user')
                ->whereIn('role', [Role::President, Role::Tresorier])->get(),
            'totalShares' => max(1, $totalShares),
            'effective' => $schedule->nextEffectiveTurn($group),
        ]);
    }

    public function update(Request $request, Group $group, CommissionService $service, CommissionSchedule $schedule): RedirectResponse
    {
        Gate::authorize('updateCommission', $group);

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'mode' => ['required_if:enabled,1', Rule::in(['fixed', 'percent', 'share'])],
            'value_fixed' => ['exclude_unless:mode,fixed', 'exclude_unless:enabled,1', 'required', 'integer', 'min:1', 'max:100000000'],
            // Pourcentage avec au plus 2 décimales : « 5 » ou « 2,5 ».
            'value_percent' => ['exclude_unless:mode,percent', 'exclude_unless:enabled,1', 'required', 'regex:/^\d{1,2}([.,]\d{1,2})?$/'],
            'value_share' => ['exclude_unless:mode,share', 'exclude_unless:enabled,1', 'required', 'integer', 'min:1', 'max:10'],
            'payer' => ['required_if:enabled,1', Rule::in(['beneficiary', 'members'])],
            'beneficiary_membership_id' => ['required_if:enabled,1', 'nullable', 'integer'],
        ], [], [
            'value_fixed' => 'montant', 'value_percent' => 'pourcentage', 'value_share' => 'nombre de parts',
            'payer' => 'qui paie', 'beneficiary_membership_id' => 'responsable qui la perçoit',
        ]);

        $rule = $request->boolean('enabled')
            ? new CommissionRule(
                enabled: true,
                mode: $data['mode'],
                value: match ($data['mode']) {
                    'fixed' => (int) $data['value_fixed'],
                    // « 2,5 » % -> 250 points de base : on stocke un entier, jamais de virgule.
                    'percent' => (int) round((float) str_replace(',', '.', $data['value_percent']) * 100),
                    'share' => (int) $data['value_share'],
                },
                payer: $data['payer'],
                beneficiaryMembershipId: (int) $data['beneficiary_membership_id'],
            )
            : CommissionRule::disabled();

        if ($rule->mode === 'percent' && $rule->value > 5000) {
            return back()->withInput()->withErrors(['value_percent' => 'Le pourcentage ne peut pas dépasser 50 %.']);
        }

        try {
            $change = $service->update($group, $rule, $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['beneficiary_membership_id' => $e->getMessage()]);
        }

        if ($change === null) {
            return redirect()->route('groups.show', $group)->with('status', 'La commission n\'a pas changé.');
        }

        // RM-27 : message prêt à envoyer à tous les membres (WhatsApp choisit le groupe ou les contacts).
        $text = "Groupe « {$group->name} » : la commission du responsable change à partir du tour {$change->effective_turn}.\n"
            .'Nouvelle règle : '.$rule->describe($group->amount_fcfa).'.';

        return redirect()->route('groups.show', $group)
            ->with('status', "Commission enregistrée. Elle s'applique à partir du tour {$change->effective_turn}.")
            ->with('share_url', WhatsApp::share($text));
    }
}
