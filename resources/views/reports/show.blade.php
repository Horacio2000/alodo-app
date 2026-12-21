{{-- Bilan du groupe (F-19) : on choisit la période, on vérifie à l'écran, puis on télécharge le PDF. --}}
@php($fcfa = fn ($n) => \App\Support\Fcfa::format($n))
<x-layout title="Bilan · {{ $group->name }}">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-4 text-2xl md:text-[28px]">Bilan du groupe</h1>

    <form method="GET" action="{{ route('reports.show', $group) }}" class="carte mb-5 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
        <x-field name="du" label="Du (vide : depuis le début)" type="date" :value="$query['du'] ?? ''" />
        <x-field name="au" label="Au" type="date" :value="$query['au'] ?? $to->toDateString()" :max="now()->toDateString()" />
        <x-button variant="contour" :arrow="false">Afficher</x-button>
    </form>

    <section class="mb-5 grid grid-cols-2 gap-3">
        <div class="rounded-2xl bg-encre p-4 text-white">
            <p class="surtitre text-white/60">Collecté</p>
            <p class="mt-1 font-display text-2xl font-medium">{{ $fcfa($totals['cotisations']) }}</p>
        </div>
        <div class="carte p-4">
            <p class="surtitre text-encre-doux">Retards à cette date</p>
            <p @class(['mt-1 font-display text-2xl font-medium', 'text-rouge-texte' => $totals['late'] > 0])>{{ $fcfa($totals['late']) }}</p>
        </div>
        <div class="carte p-4">
            <p class="surtitre text-encre-doux">Cagnottes versées</p>
            <p class="mt-1 font-display text-2xl font-medium">{{ $fcfa($totals['versements']) }}</p>
        </div>
        <div class="carte p-4">
            <p class="surtitre text-encre-doux">Commissions</p>
            <p class="mt-1 font-display text-2xl font-medium">{{ $fcfa($totals['commissions']) }}</p>
        </div>
    </section>

    {{-- QA-11 : tabindex pour faire défiler le tableau au clavier ; role + aria-label pour le lecteur d'écran. --}}
    <div class="carte mb-5 overflow-x-auto p-0" role="region" aria-label="Tableau du bilan" tabindex="0">
        <table class="w-full min-w-[36rem] text-left text-sm">
            <thead class="text-encre-doux">
                <tr class="border-b border-bordure">
                    <th class="px-4 py-3 font-medium">Membre</th>
                    <th class="px-2 text-right font-medium">Cotisations</th>
                    <th class="px-2 text-right font-medium">Pénalités</th>
                    <th class="px-2 text-right font-medium">Versements reçus</th>
                    <th class="px-4 font-medium">Solde</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="border-b border-bordure last:border-0">
                        <td class="px-4 py-3 font-semibold">{{ $row['name'] }}</td>
                        <td class="px-2 text-right tabular-nums">{{ $fcfa($row['cotisations'] + $row['supplements']) }}</td>
                        <td class="px-2 text-right tabular-nums">{{ $fcfa($row['penalites']) }}</td>
                        <td class="px-2 text-right tabular-nums">{{ $fcfa($row['versements']) }}</td>
                        <td class="px-4"><span @class(['pastille', 'pastille-retard' => $row['late'] > 0, 'pastille-ok' => $row['late'] === 0 && $row['active'], 'pastille-neutre' => ! $row['active']])>{{ $row['summary'] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($totals['supplements'] > 0)
        <p class="-mt-3 mb-5 text-sm text-encre-doux">Les cotisations incluent {{ $fcfa($totals['supplements']) }} de supplément commission payé par les membres.</p>
    @endif
    @if ($totals['penalites'] > 0 || $totals['penalites_payees'] > 0)
        <p class="mb-5 text-sm text-encre-doux">Pénalités appliquées : {{ $fcfa($totals['penalites']) }} · payées : {{ $fcfa($totals['penalites_payees']) }}.</p>
    @endif
    @if ($social_fund)
        <p class="mb-5 text-sm text-encre-doux">Caisse sociale sur la période : {{ $fcfa($social_fund['in']) }} d'entrées, {{ $fcfa($social_fund['out']) }} de sorties.</p>
    @endif

    <a href="{{ route('reports.pdf', [$group] + $query) }}" class="btn btn-primaire w-full">Télécharger le bilan PDF <x-arrow /></a>
</x-layout>
