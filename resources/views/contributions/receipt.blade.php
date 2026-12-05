{{-- Reçu d'une cotisation (F-17) : à envoyer au membre par WhatsApp. --}}
<x-layout title="Reçu n° {{ $operation->id }}">
    <p class="mb-1 text-sm"><a href="{{ route('members.show', [$group, $membership]) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $membership->user->name }}</a></p>
    <h1 class="mb-4 text-2xl md:text-[28px]">Reçu n° {{ $operation->id }}</h1>

    @if ($cancelled)
        <p class="mb-4 rounded-2xl bg-rouge-clair p-4 text-rouge-texte">Cette cotisation a été annulée.</p>
    @endif

    <pre class="mb-4 whitespace-pre-wrap carte font-sans">{{ $text }}</pre>

    @unless ($cancelled)
        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
           class="btn btn-whatsapp mb-3 w-full">
            Envoyer le reçu sur WhatsApp
        </a>
    @endunless
    <a href="{{ route('contributions.create', $group) }}" class="btn btn-contour mb-8 w-full">
        Enregistrer une autre cotisation
    </a>

    @unless ($cancelled)
        {{-- F-11 : on n'efface jamais, on annule avec un motif. --}}
        <details class="carte border-rouge-clair">
            <summary class="cursor-pointer font-semibold text-rouge-texte">Annuler cette cotisation (erreur de saisie)</summary>
            <form method="POST" action="{{ route('operations.cancel', [$group, $operation]) }}" class="mt-4 space-y-3">
                @csrf
                <x-field name="note" label="Motif (obligatoire)" required minlength="3" maxlength="500"
                         hint="Ex. : montant mal saisi, mauvais membre. L'annulation reste visible dans l'historique." />
                <button class="btn btn-danger btn-compact" data-loading="Annulation…">Confirmer l'annulation</button>
            </form>
        </details>
    @endunless
</x-layout>
