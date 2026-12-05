{{-- Reçu d'une cotisation (F-17) : à envoyer au membre par WhatsApp. --}}
<x-layout title="Reçu n° {{ $operation->id }}">
    <p class="mb-1 text-sm"><a href="{{ route('members.show', [$group, $membership]) }}" class="underline">{{ $membership->user->name }}</a></p>
    <h1 class="mb-4 text-2xl font-bold">Reçu n° {{ $operation->id }}</h1>

    @if ($cancelled)
        <p class="mb-4 rounded-lg bg-red-50 p-4 text-red-900">Cette cotisation a été annulée.</p>
    @endif

    <pre class="mb-4 whitespace-pre-wrap rounded-xl bg-white p-5 font-sans shadow-sm">{{ $text }}</pre>

    @unless ($cancelled)
        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
           class="mb-3 flex min-h-14 w-full items-center justify-center rounded-xl bg-[#25D366] text-lg font-semibold text-white">
            Envoyer le reçu sur WhatsApp
        </a>
    @endunless
    <a href="{{ route('contributions.create', $group) }}" class="mb-8 flex min-h-12 w-full items-center justify-center rounded-xl border border-encre font-semibold">
        Encaisser une autre cotisation
    </a>

    @unless ($cancelled)
        {{-- F-11 : on n'efface jamais, on annule avec un motif. --}}
        <details class="rounded-xl border border-red-200 bg-white p-5">
            <summary class="cursor-pointer font-semibold text-red-800">Annuler cette cotisation (erreur de saisie)</summary>
            <form method="POST" action="{{ route('operations.cancel', [$group, $operation]) }}" class="mt-4 space-y-3">
                @csrf
                <x-field name="note" label="Motif (obligatoire)" required minlength="3" maxlength="500"
                         hint="Ex. : montant mal saisi, mauvais membre. L'annulation reste visible dans l'historique." />
                <button class="min-h-12 rounded-lg border border-red-700 px-4 font-semibold text-red-700">Confirmer l'annulation</button>
            </form>
        </details>
    @endunless
</x-layout>
