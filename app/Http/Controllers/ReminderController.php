<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Services\Ledger\Balance;
use App\Services\Ledger\MemberLedger;
use App\Support\Fcfa;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Rappels (F-18, US-04) : tous les membres en retard sur une seule page, chacun avec
 * son message WhatsApp déjà écrit. Le trésorier n'a plus qu'à appuyer sur « Envoyer ».
 *
 * Lot 11 : un message à partager dans le groupe WhatsApp en un clic (0 FCFA).
 * Lot 12 : plus aucun SMS, tout passe par WhatsApp.
 */
class ReminderController extends Controller
{
    public function index(Group $group, MemberLedger $ledger): View
    {
        Gate::authorize('recordOperations', $group);

        $rows = $ledger->rows($group->activeMemberships()->with('user')->get()->each->setRelation('group', $group))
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
            'groupShareUrl' => WhatsApp::share(self::groupMessage($group, $rows->filter(fn ($row) => $row['balance']->isLate())->count())),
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

    /** Le message de rappel : poli, court, avec le montant exact (US-04). */
    public static function message(Group $group, string $name, Balance $balance): string
    {
        $lines = ["Bonjour {$name}, petit rappel du groupe « {$group->name} »."];
        if ($balance->overdue() > 0) {
            $lines[] = 'Cotisations en retard : '.Fcfa::format($balance->overdue()).'.';
        }
        if ($balance->catchUp() > 0) {
            $lines[] = 'À rattraper (échéances d\'avant votre arrivée) : '.Fcfa::format($balance->catchUp()).'.';
        }
        // QA-21 : l'échéance du jour n'est pas un retard : on le dit sans reproche.
        if ($balance->dueToday() > 0) {
            $lines[] = 'À payer aujourd\'hui : '.Fcfa::format($balance->dueToday()).'.';
        }
        if ($balance->penalties > 0) {
            $lines[] = 'Pénalités : '.Fcfa::format($balance->penalties).'.';
        }
        $lines[] = 'Total à régler : '.Fcfa::format($balance->owed()).'. Merci !';

        return implode("\n", $lines);
    }
}
