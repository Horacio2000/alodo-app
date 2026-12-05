{{-- Encadré du solde, partagé par la fiche membre et l'espace membre. --}}
<section @class([
    'mb-6 rounded-xl p-5',
    'bg-red-50 text-red-900' => $balance->isLate(),
    'bg-green-50 text-green-900' => ! $balance->isLate(),
])>
    <p class="text-2xl font-bold">{{ $balance->summary() }}</p>
    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
        <dt>Dû à ce jour</dt>
        <dd>{{ \App\Support\Fcfa::format($balance->due()) }}</dd>
        <dt>Payé</dt>
        <dd>{{ \App\Support\Fcfa::format($balance->paid) }}</dd>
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

@if ($turns->isNotEmpty())
    <section class="mb-6 rounded-xl bg-white p-5 shadow-sm">
        <h2 class="mb-2 font-semibold">{{ $turns->count() > 1 ? 'Mes tours' : 'Mon tour' }}</h2>
        <ul class="space-y-1">
            @foreach ($turns as $turn)
                <li>Tour n° {{ $turn->position }} : {{ $turn->due_on->translatedFormat('j F Y') }}</li>
            @endforeach
        </ul>
    </section>
@endif
