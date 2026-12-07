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
 */
class ReminderController extends Controller
{
    public function index(Group $group, MemberLedger $ledger): View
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
        ]);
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
