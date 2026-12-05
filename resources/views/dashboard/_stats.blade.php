{{--
    Statistiques du responsable (F-28, US-09). Les barres sont du simple HTML/CSS,
    sans bibliothèque JavaScript (NF-03) : la largeur d'une barre = sa part du maximum.
--}}
@php
    $fcfa = fn ($n) => \App\Support\Fcfa::format($n);
    $maxMonth = max(1, max(array_column($stats['by_month'], 'amount')));
@endphp
<section class="mb-8" aria-labelledby="stats-titre">
    <h2 id="stats-titre" class="mb-3 text-xl">Mon activité de responsable</h2>

    <div class="mb-3 grid grid-cols-2 gap-3">
        <div class="rounded-2xl bg-encre p-4 text-white">
            <p class="surtitre text-white/60">Mes gains</p>
            <p class="mt-1 font-display text-2xl font-medium">{{ $fcfa($stats['total_commission']) }}</p>
            <p class="text-sm text-white/70">commissions perçues</p>
        </div>
        <div class="carte p-4">
            <p class="surtitre text-encre-doux">Payé à temps</p>
            <p class="mt-1 font-display text-2xl font-medium">{{ $stats['on_time_rate'] !== null ? $stats['on_time_rate'].' %' : '—' }}</p>
            <p class="text-sm text-encre-doux">{{ $stats['on_time_counted'] }} échéance(s) passée(s)</p>
        </div>
        <div class="carte p-4">
            <p class="surtitre text-encre-doux">Retards en cours</p>
            <p @class(['mt-1 font-display text-2xl font-medium', 'text-rouge-texte' => $stats['late_amount'] > 0])>{{ $fcfa($stats['late_amount']) }}</p>
            <p class="text-sm text-encre-doux">{{ $stats['late_members'] }} membre(s) en retard</p>
        </div>
        <div class="carte p-4">
            <p class="surtitre text-encre-doux">Collecté</p>
            <p class="mt-1 font-display text-2xl font-medium">{{ $fcfa($stats['collected_total']) }}</p>
            <p class="text-sm text-encre-doux">dont {{ $fcfa($stats['collected_month']) }} ce mois-ci</p>
        </div>
    </div>

    <div class="carte mb-3">
        <h3 class="mb-3 font-sans text-base font-semibold">Mes commissions des 6 derniers mois</h3>
        <ul class="space-y-2 text-sm">
            @foreach ($stats['by_month'] as $month)
                <li class="grid grid-cols-[4.5rem_1fr_auto] items-center gap-3">
                    <span class="text-encre-doux">{{ $month['label'] }}</span>
                    <span class="h-3 overflow-hidden rounded-full bg-brume">
                        <span class="block h-full rounded-full bg-rouge" style="width: {{ round($month['amount'] / $maxMonth * 100) }}%"></span>
                    </span>
                    <span class="tabular-nums">{{ $fcfa($month['amount']) }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <details class="carte">
        <summary class="cursor-pointer font-semibold">Par groupe et par Mutuelle</summary>
        <table class="mt-3 w-full text-left text-sm">
            <thead class="text-encre-doux">
                <tr><th class="py-1 font-medium">Groupe</th><th class="text-right font-medium">Ce cycle</th><th class="text-right font-medium">Depuis le début</th></tr>
            </thead>
            <tbody>
                @foreach ($stats['by_group'] as $row)
                    <tr class="border-t border-bordure">
                        <td class="py-2">{{ $row['name'] }}@if ($row['mutuelle'])<br><span class="text-encre-doux">{{ $row['mutuelle'] }}</span>@endif</td>
                        <td class="text-right tabular-nums">{{ $fcfa($row['cycle']) }}</td>
                        <td class="text-right tabular-nums">{{ $fcfa($row['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <ul class="mt-4 space-y-1 border-t border-bordure pt-3 text-sm">
            @foreach ($stats['by_mutuelle'] as $row)
                <li class="flex justify-between gap-3"><span>{{ $row['name'] }}</span><span class="tabular-nums">{{ $fcfa($row['total']) }}</span></li>
            @endforeach
        </ul>
    </details>
</section>
