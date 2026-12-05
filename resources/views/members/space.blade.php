{{-- Espace membre ouvert par le lien personnel (F-16, US-05). Lecture seule. --}}
<x-layout :title="$group->name">
    <x-slot:head>
        {{-- Page privée : les moteurs de recherche ne doivent pas l'indexer. --}}
        <meta name="robots" content="noindex">
    </x-slot:head>

    <p class="mb-1 text-sm text-gray-600">{{ $group->name }}</p>
    <h1 class="mb-4 text-2xl font-bold">Bonjour {{ $membership->user->name }}</h1>

    @include('members._balance')

    <h2 class="mb-3 text-xl font-semibold">Mes paiements</h2>
    @include('members._history', ['operations' => $operations])
</x-layout>
