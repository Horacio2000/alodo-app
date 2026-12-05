{{-- Reçu d'un versement (RM-26) : cagnotte brute, commission, montant net. --}}
<x-layout title="Versement n° {{ $operation->id }}">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-4 text-2xl md:text-[28px]">Reçu de versement</h1>

    <pre class="carte mb-4 whitespace-pre-wrap font-sans">{{ $text }}</pre>

    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-whatsapp mb-3 w-full">Envoyer le reçu sur WhatsApp</a>

    @if ($next)
        <p class="carte p-4">
            <span class="surtitre text-encre-doux">Tour suivant</span><br>
            Tour {{ $next->position }} : {{ $next->membership->user->name }}, {{ $next->due_on->translatedFormat('l j F') }}.
        </p>
    @else
        <p class="carte p-4">C'était le dernier tour du cycle.</p>
    @endif
</x-layout>
