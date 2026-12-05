{{-- Espace membre ouvert par le lien personnel (F-16, US-05). Lecture seule. --}}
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

    @include('members._balance')

    <h2 class="mb-3 text-xl">Mes paiements</h2>
    @include('members._history', ['operations' => $operations])

    @if ($group->type === \App\Enums\GroupType::Rotative)
        <section class="carte mt-6 text-sm">
            <h2 class="mb-2 font-sans text-base font-semibold">Commission du responsable</h2>
            <x-commission :group="$group" />
        </section>
    @endif
</x-layout>
