{{-- Un reçu vu depuis l'espace membre (F-17) : le même texte que celui du trésorier. --}}
<x-layout title="Reçu n° {{ $operation->id }}">
    <x-slot:head><meta name="robots" content="noindex"></x-slot:head>

    <p class="mb-1 text-sm"><a href="{{ route('member-space.show', $token) }}" class="font-medium text-encre-doux hover:text-encre">← Mon espace</a></p>
    <h1 class="mb-4 text-2xl md:text-[28px]">Reçu n° {{ $operation->id }}</h1>

    @if ($operation->reversal)
        <p class="mb-4 rounded-2xl bg-rouge-clair p-4 text-rouge-texte">Ce paiement a été annulé : {{ $operation->reversal->note }}</p>
    @endif

    <pre class="carte whitespace-pre-wrap font-sans">{{ $text }}</pre>
</x-layout>
