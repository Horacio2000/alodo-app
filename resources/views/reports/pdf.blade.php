{{--
    Bilan PDF (F-19), mis en page pour l'assemblée générale.
    Le PDF est fabriqué par dompdf, qui ne lit pas Tailwind : les styles sont donc écrits ici,
    avec les couleurs des Fondations. Police DejaVu Sans (incluse dans dompdf, gère les accents).
--}}
@php($fcfa = fn ($n) => \App\Support\Fcfa::format($n))
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Bilan {{ $group->name }}</title>
<style>
    @page { margin: 28px 32px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1E252C; }
    h1 { font-size: 18px; margin: 0 0 2px; font-weight: normal; }
    h2 { font-size: 12px; margin: 18px 0 6px; text-transform: uppercase; letter-spacing: 1px; color: #56606A; }
    .logo { font-size: 16px; font-weight: bold; margin-bottom: 14px; }
    .logo span { color: #D94535; }
    .muted { color: #56606A; }
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; color: #56606A; font-weight: normal; border-bottom: 1px solid #E2E6EA; padding: 5px 4px; }
    td { border-bottom: 1px solid #E2E6EA; padding: 5px 4px; }
    .num { text-align: right; white-space: nowrap; }
    tfoot td { font-weight: bold; border-top: 2px solid #1E252C; border-bottom: 0; }
    .late { color: #B9362A; }
    .kpis td { border: 0; padding: 8px; background: #F3F5F7; width: 25%; }
    .kpis .big { font-size: 13px; font-weight: bold; }
</style>
</head>
<body>
    <div class="logo"><span>●</span> alodo</div>
    <h1>Bilan · {{ $group->name }}</h1>
    <p class="muted">
        Période : {{ $from ? 'du '.$from->format('d/m/Y') : 'depuis le début ('.$group->starts_on->format('d/m/Y').')' }} au {{ $to->format('d/m/Y') }}.
        Cotisation : {{ $fcfa($group->amount_fcfa) }} par main, {{ mb_strtolower($group->frequency->label()) }}.
        Édité le {{ $generatedAt->format('d/m/Y à H:i') }} par {{ $author->name }}.
    </p>

    <table class="kpis">
        <tr>
            <td>Collecté<br><span class="big">{{ $fcfa($totals['cotisations']) }}</span></td>
            <td>Cagnottes versées<br><span class="big">{{ $fcfa($totals['versements']) }}</span></td>
            <td>Commissions du responsable<br><span class="big">{{ $fcfa($totals['commissions']) }}</span></td>
            <td>Retards au {{ $to->format('d/m/Y') }}<br><span class="big {{ $totals['late'] > 0 ? 'late' : '' }}">{{ $fcfa($totals['late']) }}</span> ({{ $totals['late_members'] }} membre(s))</td>
        </tr>
    </table>

    <h2>Par membre</h2>
    <table>
        <thead>
            <tr><th>Membre</th><th class="num">Mains</th><th class="num">Cotisations</th><th class="num">Supplément commission</th><th class="num">Pénalités</th><th class="num">Versements reçus</th><th>Solde au {{ $to->format('d/m/Y') }}</th></tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="num">{{ $row['shares'] }}</td>
                    <td class="num">{{ $fcfa($row['cotisations']) }}</td>
                    <td class="num">{{ $fcfa($row['supplements']) }}</td>
                    <td class="num">{{ $fcfa($row['penalites']) }}</td>
                    <td class="num">{{ $fcfa($row['versements']) }}</td>
                    <td class="{{ $row['late'] > 0 ? 'late' : '' }}">{{ $row['summary'] }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td>Total</td><td></td>
                <td class="num">{{ $fcfa($totals['cotisations']) }}</td>
                <td class="num">{{ $fcfa($totals['supplements']) }}</td>
                <td class="num">{{ $fcfa($totals['penalites']) }}</td>
                <td class="num">{{ $fcfa($totals['versements']) }}</td>
                <td class="late">{{ $totals['late'] > 0 ? 'Retards : '.$fcfa($totals['late']) : 'Tous à jour' }}</td>
            </tr>
        </tfoot>
    </table>
    @if ($totals['penalites'] > 0 || $totals['penalites_payees'] > 0)
        <p>Pénalités appliquées : {{ $fcfa($totals['penalites']) }} · payées : {{ $fcfa($totals['penalites_payees']) }}.</p>
    @endif
    @if ($social_fund)
        <p>Caisse sociale sur la période : {{ $fcfa($social_fund['in']) }} d'entrées, {{ $fcfa($social_fund['out']) }} de sorties.</p>
    @endif

    @if ($payouts->isNotEmpty())
        <h2>Cagnottes versées</h2>
        <table>
            <thead><tr><th>Tour</th><th>Bénéficiaire</th><th>Date</th><th class="num">Commission</th><th class="num">Montant reçu</th></tr></thead>
            <tbody>
                @foreach ($payouts as $payout)
                    <tr>
                        <td>{{ $payout['position'] }}</td>
                        <td>{{ $payout['name'] }}</td>
                        <td>{{ $payout['paid_on']->format('d/m/Y') }}</td>
                        <td class="num">{{ $fcfa($payout['commission']) }}</td>
                        <td class="num">{{ $fcfa($payout['net']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p class="muted" style="margin-top: 18px;">
        Les montants viennent du journal d'opérations d'Alodo ; les opérations annulées sont exclues.
        Commission : {{ app(\App\Services\Commission\CommissionSchedule::class)->current($group)->describe($group->amount_fcfa) }}.
    </p>
</body>
</html>
