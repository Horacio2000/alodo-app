{{-- Messages du formulaire Contact du site vitrine (lot 10). L'équipe répond sur WhatsApp, puis range le message. --}}
<x-layout title="Messages · Administration">
    <h1 class="mb-4 text-2xl md:text-[28px]">Administration</h1>
    @include('admin._nav')

    <ul class="space-y-3">
        @forelse ($messages as $message)
            <li @class(['carte', 'opacity-60' => $message->handled_at])>
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold">{{ $message->name }} · <a href="https://wa.me/{{ ltrim($message->phone, '+') }}" target="_blank" rel="noopener" class="lien">{{ $message->phone }}</a></p>
                        <p class="text-sm text-encre-doux">{{ $message->groupSizeLabel() }} · reçu le {{ $message->created_at->format('d/m/Y à H:i') }}{{ $message->locale === 'fon' ? ' · site en fon' : '' }}</p>
                    </div>
                    @if ($message->handled_at)
                        <span class="pastille pastille-ok">Traité le {{ $message->handled_at->format('d/m/Y') }}</span>
                    @else
                        <form method="POST" action="{{ route('admin.messages.handled', $message) }}">
                            @csrf
                            <button class="btn btn-contour btn-compact">Marquer comme traité</button>
                        </form>
                    @endif
                </div>
                <p class="mt-3 whitespace-pre-line">{{ $message->message }}</p>
            </li>
        @empty
            <li class="carte text-encre-doux">Aucun message pour l'instant.</li>
        @endforelse
    </ul>

    <div class="mt-4">{{ $messages->links() }}</div>
</x-layout>
