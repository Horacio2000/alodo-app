{{--
    Espace membre ouvert par le lien personnel (F-16, US-05). Lecture seule.
    Conçu pour s'afficher vite en 3G : pas d'image, tout est calculé côté serveur.
--}}
<x-layout :title="$group->name">
    <x-slot:head>
        {{-- Page privée : les moteurs de recherche ne doivent pas l'indexer. --}}
        <meta name="robots" content="noindex">
    </x-slot:head>

    <p class="mb-1 text-sm text-encre-doux">{{ $group->name }}</p>
    <h1 class="mb-4 text-2xl md:text-[28px]">Bonjour {{ $membership->user->name }}</h1>

    {{-- RM-27 : chaque membre est prévenu d'un changement de commission dans son espace. --}}
    @if ($commissionNews)
        <div class="mb-4 rounded-2xl bg-sable px-4 py-3" role="status">
            <strong>La commission du responsable change</strong> à partir du tour {{ $commissionNews->effective_turn }} :
            {{ \App\Services\Commission\CommissionRule::fromArray($commissionNews->new_rules['commission'] ?? null)->describe($group->amount_fcfa) }}.
        </div>
    @endif

    {{-- Mon tour, comme la carte sombre du tableau du groupe (Fondations). --}}
    @if ($turns->isNotEmpty())
        <section class="mb-5 rounded-2xl bg-encre p-5 text-white" aria-labelledby="mon-tour">
            <h2 id="mon-tour" class="surtitre font-sans text-white/60">{{ $turns->count() > 1 ? 'Mes tours' : 'Mon tour' }}</h2>
            <ul class="mt-2 space-y-3">
                @foreach ($turns as $turn)
                    @php($payout = $payoutsByTurn[$turn->id] ?? null)
                    <li>
                        <p class="font-display text-2xl font-medium">Tour {{ $turn->position }} sur {{ $turnsCount }}</p>
                        <p class="flex items-center gap-2 text-white/80">
                            <span @class(['size-2 shrink-0 rounded-full', 'bg-[#3FA37F]' => $payout, 'bg-rouge' => ! $payout]) aria-hidden="true"></span>
                            @if ($payout)
                                Cagnotte reçue le {{ $payout->paid_on->translatedFormat('j F Y') }} : {{ \App\Support\Fcfa::format($payout->amount_fcfa) }}
                            @else
                                {{ ucfirst($turn->due_on->translatedFormat('l j F Y')) }}
                                @if ($turn->due_on->isFuture())
                                    · dans {{ (int) today()->diffInDays($turn->due_on) }} jour(s)
                                @endif
                            @endif
                        </p>
                    </li>
                @endforeach
            </ul>
            @if ($currentTurn)
                <p class="mt-4 border-t border-white/15 pt-3 text-sm text-white/70">Tour en cours dans le groupe : n° {{ $currentTurn->position }}.</p>
            @endif
        </section>
    @endif

    @include('members._balance', ['hideTurns' => true])

    <h2 class="mb-3 text-xl">Mes paiements et reçus</h2>
    @include('members._history', [
        'operations' => $operations,
        'receiptUrl' => fn ($op) => route('member-space.receipt', [$token, $op->id]),
    ])

    {{-- US-05 : les soldes des autres seulement si le groupe l'a choisi. --}}
    @if ($others->isNotEmpty())
        <h2 class="mb-3 mt-6 text-xl">Les membres du groupe</h2>
        <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
            @foreach ($others as $row)
                <li class="flex items-center gap-3 px-4 py-3">
                    <x-avatar :user="$row['membership']->user" size="sm" />
                    <span class="flex-1">{{ $row['membership']->user->name }}</span>
                    <span @class(['pastille', 'pastille-retard' => $row['balance']->isLate(), 'pastille-ok' => ! $row['balance']->isLate()])>
                        {{ $row['balance']->isLate() ? 'En retard' : 'Payé' }}
                    </span>
                </li>
            @endforeach
        </ul>
    @endif

    <section class="carte mt-6 text-sm">
        <h2 class="mb-2 font-sans text-base font-semibold">Règles du groupe</h2>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-1">
            <dt class="text-encre-doux">Cotisation</dt>
            <dd>{{ \App\Support\Fcfa::format($group->amount_fcfa) }} par main, {{ mb_strtolower($group->frequency->label()) }}</dd>
            <dt class="text-encre-doux">Mes mains</dt>
            <dd>{{ $membership->shares }}</dd>
            <dt class="text-encre-doux">Pénalité de retard</dt>
            <dd>{{ $group->rule('penalty_fcfa', 0) > 0 ? \App\Support\Fcfa::format($group->rule('penalty_fcfa')).' après '.$group->rule('grace_days').' jour(s)' : 'Aucune' }}</dd>
        </dl>
        @if ($group->type === \App\Enums\GroupType::Rotative)
            <h3 class="mb-1 mt-4 font-sans text-base font-semibold">Commission du responsable</h3>
            <x-commission :group="$group" />
        @endif
    </section>
</x-layout>
