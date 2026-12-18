<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Membership;
use App\Services\Audit\AuditLogger;
use App\Services\Ledger\Balance;
use App\Services\Ledger\MemberLedger;
use App\Services\Sms\SmsBudget;
use App\Services\Sms\SmsUnavailable;
use App\Support\Fcfa;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Rappels (F-18, US-04) : tous les membres en retard sur une seule page, chacun avec
 * son message WhatsApp déjà écrit. Le trésorier n'a plus qu'à appuyer sur « Envoyer ».
 *
 * Lot 11 : un message à partager dans le groupe WhatsApp en un clic (0 FCFA), et l'envoi par SMS
 * pour les groupes abonnés (compté sur le quota du groupe, jamais payé par Alodo).
 */
class ReminderController extends Controller
{
    public function index(Group $group, MemberLedger $ledger, SmsBudget $sms): View
    {
        Gate::authorize('recordOperations', $group);

        $rows = $group->activeMemberships()->with('user')->get()
            ->map(fn ($m) => ['membership' => $m, 'balance' => $ledger->balance($m)])
            ->filter(fn ($row) => $row['balance']->hasDebt())
            ->sortByDesc(fn ($row) => $row['balance']->owed())
            ->map(function ($row) use ($group) {
                $text = self::message($group, $row['membership']->user->name, $row['balance']);

                return $row + ['text' => $text, 'url' => WhatsApp::link($row['membership']->user->phone, $text)];
            })
            ->values();

        return view('reminders.index', [
            'group' => $group,
            'rows' => $rows,
            'total' => $rows->sum(fn ($row) => $row['balance']->owed()),
            'groupShareUrl' => WhatsApp::share(self::groupMessage($group, $rows->count())),
            'sms' => $sms->summary($group),
        ]);
    }

    /**
     * Le rappel pour le groupe WhatsApp : volontairement SANS noms ni montants.
     * Les retards de chacun ne regardent que lui : chacun voit son montant exact dans son espace.
     */
    public static function groupMessage(Group $group, int $lateCount): string
    {
        return implode("\n", [
            "Petit rappel du groupe « {$group->name} » : pensez à vos cotisations.",
            $lateCount > 1
                ? "{$lateCount} membres ont un retard."
                : ($lateCount === 1 ? 'Un membre a un retard.' : 'Tout le monde est à jour, merci !'),
            'Votre montant exact est dans votre lien Alodo personnel. Merci à tous !',
        ]);
    }

    /** Lot 11 : le même rappel, mais par SMS (membre sans WhatsApp). Compté sur le quota du groupe. */
    public function sendSms(Request $request, Group $group, Membership $membership, MemberLedger $ledger, SmsBudget $sms): RedirectResponse
    {
        Gate::authorize('recordOperations', $group);
        abort_unless($membership->group_id === $group->id && $membership->active, 404);

        $balance = $ledger->balance($membership);
        if (! $balance->hasDebt()) {
            return back()->with('status', $membership->user->name.' est à jour : aucun rappel à envoyer.');
        }

        try {
            $sms->sendForGroup($group, $membership->user->phone, self::message($group, $membership->user->name, $balance), $request->user());
        } catch (SmsUnavailable $e) {
            return back()->withErrors(['sms' => $e->getMessage()]);
        }

        AuditLogger::record('reminder.sms', $request->user(), $group->id, [
            'membership_id' => $membership->id,
            'motif' => 'Rappel SMS à '.$membership->user->name,
        ]);

        return back()->with('status', 'Rappel envoyé par SMS à '.$membership->user->name.'.');
    }

    /** Le message de rappel : poli, court, avec le montant exact (US-04). */
    public static function message(Group $group, string $name, Balance $balance): string
    {
        $lines = ["Bonjour {$name}, petit rappel du groupe « {$group->name} »."];
        if ($balance->late() > 0) {
            $lines[] = 'Cotisations en retard : '.Fcfa::format($balance->late()).'.';
        }
        if ($balance->penalties > 0) {
            $lines[] = 'Pénalités : '.Fcfa::format($balance->penalties).'.';
        }
        $lines[] = 'Total à régler : '.Fcfa::format($balance->owed()).'. Merci !';

        return implode("\n", $lines);
    }
}
