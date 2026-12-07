{{-- Rappels (F-18, US-04) : chaque membre en retard, avec son message WhatsApp déjà écrit. --}}
<x-layout title="Rappels">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-2 text-2xl md:text-[28px]">Rappels</h1>

    @if ($rows->isEmpty())
        <p class="carte p-4">Tout le monde est à jour. Aucun rappel à envoyer.</p>
    @else
        <p class="mb-5 text-encre-doux">
            {{ $rows->count() }} membre{{ $rows->count() > 1 ? 's' : '' }} en retard · {{ \App\Support\Fcfa::format($total) }} à récupérer.
            Chaque bouton ouvre WhatsApp avec le message prêt : il ne reste qu'à l'envoyer.
        </p>

        <ul class="space-y-3">
            @foreach ($rows as $row)
                @php($m = $row['membership'])
                <li class="carte">
                    <div class="mb-3 flex items-center gap-3">
                        <x-avatar :user="$m->user" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('members.show', [$group, $m]) }}" class="block truncate font-semibold hover:underline">{{ $m->user->name }}</a>
                            <p class="text-sm text-encre-doux">{{ $row['balance']->summary() }}</p>
                        </div>
                        <span class="pastille pastille-retard">{{ \App\Support\Fcfa::format($row['balance']->owed()) }}</span>
                    </div>
                    <details class="mb-3 text-sm">
                        <summary class="cursor-pointer text-encre-doux">Voir le message</summary>
                        <pre class="mt-2 whitespace-pre-wrap rounded-xl bg-brume p-3 font-sans">{{ $row['text'] }}</pre>
                    </details>
                    <a href="{{ $row['url'] }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-compact w-full">Envoyer le rappel sur WhatsApp</a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layout>
