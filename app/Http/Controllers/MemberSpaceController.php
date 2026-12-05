<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Services\Ledger\MemberLedger;
use App\Services\Members\MemberService;
use Illuminate\View\View;

/**
 * Espace membre par lien personnel (F-16, US-05) : /a/{jeton}.
 * Pas de mot de passe au MVP : le lien EST la clé. On compare l'empreinte du jeton
 * reçu à celle stockée ; un lien révoqué ou d'un membre désactivé ne marche plus.
 */
class MemberSpaceController extends Controller
{
    public function show(string $token, MemberLedger $ledger): View
    {
        $membership = Membership::where('access_token', MemberService::hashToken($token))
            ->where('active', true)
            ->with(['group', 'user'])
            ->first();

        abort_if($membership === null, 404);

        return view('members.space', [
            'membership' => $membership,
            'group' => $membership->group,
            'balance' => $ledger->balance($membership),
            'operations' => $membership->operations()->with('reversal')->latest('id')->get(),
            'turns' => $membership->turns()->orderBy('position')->get(),
        ]);
    }
}
