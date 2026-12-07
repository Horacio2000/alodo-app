{{-- Encadré du solde, partagé par la fiche membre et l'espace membre. --}}
<section @class([
    'mb-6 rounded-2xl p-5',
    'bg-rouge-clair text-rouge-texte' => $balance->hasDebt(),
    'bg-vert-clair text-vert' => ! $balance->hasDebt(),
])>
    <p class="font-display text-2xl font-medium">{{ $balance->summary() }}</p>
    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
        <dt>Dû à ce jour</dt>
        <dd>{{ \App\Support\Fcfa::format($balance->due()) }}</dd>
        <dt>Payé</dt>
        <dd>{{ \App\Support\Fcfa::format($balance->paid) }}</dd>
        @if ($balance->penalties > 0)
            <dt>Pénalités à payer</dt>
            <dd>{{ \App\Support\Fcfa::format($balance->penalties) }}</dd>
        @endif
        <dt>Par échéance</dt>
        <dd>{{ \App\Support\Fcfa::format($balance->perPeriod) }}</dd>
        @if ($balance->nextUnpaidDueOn)
            <dt>Prochaine échéance</dt>
            <dd>
                {{ $balance->nextUnpaidDueOn->format('d/m/Y') }}
                @if ($balance->paidOnNext > 0)
                    (reste {{ \App\Support\Fcfa::format($balance->perPeriod - $balance->paidOnNext) }})
                @endif
            </dd>
        @endif
    </dl>
</section>

@if (empty($hideTurns) && $turns->isNotEmpty())
    <section class="mb-6 carte">
        <h2 class="mb-2 font-semibold">{{ $turns->count() > 1 ? 'Mes tours' : 'Mon tour' }}</h2>
        <ul class="space-y-2">
            @foreach ($turns as $turn)
                <li>Tour n° {{ $turn->position }} : {{ $turn->due_on->translatedFormat('j F Y') }}</li>
            @endforeach
        </ul>
    </section>
@endif
