{{-- Journal des actions du groupe (F-20) : auteur, date, nature. Rien ne s'y efface. --}}
<x-layout title="Journal du groupe">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-2 text-2xl md:text-[28px]">Journal du groupe</h1>
    <p class="mb-5 text-encre-doux">Toutes les actions faites dans le groupe, de la plus récente à la plus ancienne. Ce journal ne se modifie pas.</p>

    @if ($logs->isEmpty())
        <p class="carte p-4">Aucune action pour l'instant.</p>
    @else
        <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
            @foreach ($logs as $log)
                @php($details = \App\Support\AuditLabel::details($log))
                <li class="p-4">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="font-semibold">{{ \App\Support\AuditLabel::action($log) }}</p>
                        <p class="text-sm text-encre-doux">{{ $log->created_at->format('d/m/Y à H:i') }}</p>
                    </div>
                    <p class="text-sm text-encre-doux">
                        Par {{ $log->user?->name ?? 'Alodo (automatique)' }}
                        @if ($details) · {{ $details }} @endif
                    </p>
                </li>
            @endforeach
        </ul>

        @if ($logs->hasPages())
            <nav class="mt-4 flex items-center justify-between text-sm" aria-label="Pages du journal">
                @if ($logs->onFirstPage())
                    <span></span>
                @else
                    <a href="{{ $logs->previousPageUrl() }}" class="lien">← Plus récent</a>
                @endif
                <span class="text-encre-doux">Page {{ $logs->currentPage() }} sur {{ $logs->lastPage() }}</span>
                @if ($logs->hasMorePages())
                    <a href="{{ $logs->nextPageUrl() }}" class="lien">Plus ancien →</a>
                @else
                    <span></span>
                @endif
            </nav>
        @endif
    @endif
</x-layout>
