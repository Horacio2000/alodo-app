<?php

namespace App\Http\Controllers;

use App\Enums\OperationType;
use App\Models\Membership;
use App\Models\Operation;
use App\Services\Commission\CommissionSchedule;
use App\Services\Ledger\MemberLedger;
use App\Services\Members\MemberService;
use App\Services\Receipts\ReceiptText;
use App\Services\Turns\PayoutService;
use Illuminate\View\View;

/**
 * Espace membre par lien personnel (F-16, US-05) : /a/{jeton}.
 * Pas de mot de passe au MVP : le lien EST la clé. On compare l'empreinte du jeton
 * reçu à celle stockée ; un lien révoqué ou d'un membre désactivé ne marche plus.
 * Tout est en lecture seule : le membre consulte, il ne modifie rien.
 */
class MemberSpaceController extends Controller
{
    public function show(string $token, MemberLedger $ledger, CommissionSchedule $commissions, PayoutService $payouts): View
    {
        $membership = $this->membership($token);
        $group = $membership->group;
        $cycle = $group->currentCycle();

        // Mes tours du cycle en cours, avec la cagnotte reçue quand le tour est versé.
        $turns = $cycle?->turns()->where('membership_id', $membership->id)->orderBy('position')->get() ?? collect();
        $payoutsByTurn = Operation::whereIn('turn_id', $turns->pluck('id'))
            ->where('type', OperationType::Versement)->notCancelled()->get()->keyBy('turn_id');

        // US-05 : les autres membres seulement si le groupe l'a autorisé.
        $others = $group->rule('balances_visible_to_members', false)
            ? $group->activeMemberships()->with('user')->get()->sortBy('user.name')
                ->map(fn ($m) => ['membership' => $m, 'balance' => $ledger->balance($m)])
            : collect();

        return view('members.space', [
            'token' => $token,
            'membership' => $membership,
            'group' => $group,
            'balance' => $ledger->balance($membership),
            'operations' => $membership->operations()->with(['reversal', 'related.reversal'])->latest('id')->get(),
            'turns' => $turns,
            'payoutsByTurn' => $payoutsByTurn,
            'turnsCount' => $cycle?->turns()->count() ?? 0,
            'currentTurn' => $payouts->nextTurn($group),
            'others' => $others,
            // Changement de commission à venir, ou décidé il y a moins de 30 jours (RM-27).
            'commissionNews' => $commissions->pending($group)
                ?? $commissions->history($group)->last(fn ($c) => $c->created_at->greaterThan(now()->subDays(30))),
        ]);
    }

    /** Un reçu du membre (F-17) : le même texte que celui envoyé par le trésorier. */
    public function receipt(string $token, int $operation, ReceiptText $receipts): View
    {
        $membership = $this->membership($token);
        // Uniquement SES opérations : changer le numéro dans l'adresse ne montre rien d'autre (404).
        $operation = $membership->operations()
            ->whereIn('type', [OperationType::Cotisation, OperationType::Versement])
            ->with('reversal')
            ->findOrFail($operation);

        return view('members.space-receipt', [
            'token' => $token,
            'group' => $membership->group,
            'operation' => $operation,
            'text' => $receipts->for($operation),
        ]);
    }

    private function membership(string $token): Membership
    {
        $membership = Membership::where('access_token', MemberService::hashToken($token))
            ->where('active', true)
            ->with(['group', 'user'])
            ->first();

        abort_if($membership === null, 404);

        return $membership;
    }
}
