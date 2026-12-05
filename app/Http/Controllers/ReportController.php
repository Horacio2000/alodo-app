<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Services\Audit\AuditLogger;
use App\Services\Reports\GroupReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Bilan du groupe (F-19) : aperçu à l'écran, puis export PDF. */
class ReportController extends Controller
{
    public function show(Request $request, Group $group, GroupReport $reports): View
    {
        Gate::authorize('exportReport', $group);
        [$from, $to] = $this->period($request);

        return view('reports.show', $reports->build($group, $from, $to) + [
            'query' => $request->only(['du', 'au']),
        ]);
    }

    public function pdf(Request $request, Group $group, GroupReport $reports): Response
    {
        Gate::authorize('exportReport', $group);
        [$from, $to] = $this->period($request);

        AuditLogger::record('report.exported', $request->user(), $group->id, [
            'du' => $from?->toDateString(), 'au' => $to->toDateString(),
        ]);

        $data = $reports->build($group, $from, $to) + ['author' => $request->user(), 'generatedAt' => now()];

        return Pdf::loadView('reports.pdf', $data)
            ->setPaper('a4')
            // N'embarquer que les lettres utilisées de la police : le PDF passe d'environ 900 Ko à quelques dizaines (NF-03).
            ->setOption('isFontSubsettingEnabled', true)
            ->download('bilan-'.Str::slug($group->name).'-'.$to->format('Y-m-d').'.pdf');
    }

    /** Période choisie : ?du=AAAA-MM-JJ&au=AAAA-MM-JJ. Sans "du" : depuis le début. "au" : aujourd'hui au plus tard. */
    private function period(Request $request): array
    {
        $data = $request->validate([
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
        ]);

        $to = isset($data['au']) ? CarbonImmutable::parse($data['au']) : CarbonImmutable::today();

        return [isset($data['du']) ? CarbonImmutable::parse($data['du']) : null, $to->min(CarbonImmutable::today())];
    }
}
