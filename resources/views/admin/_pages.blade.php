{{-- Liens « Précédent / Suivant » d'une liste découpée en pages de 30 (NF-03). --}}
@if ($paginator->hasPages())
    <nav class="flex items-center justify-between text-sm" aria-label="Pages">
        @if ($paginator->onFirstPage()) <span></span> @else <a href="{{ $paginator->previousPageUrl() }}" class="lien">← Précédent</a> @endif
        <span class="text-encre-doux">Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages()) <a href="{{ $paginator->nextPageUrl() }}" class="lien">Suivant →</a> @else <span></span> @endif
    </nav>
@endif
