{{-- Indicateurs globaux de la plateforme (F-22). Des compteurs seulement : aucun solde de groupe. --}}
<x-layout title="Administration">
    <h1 class="mb-4 text-2xl md:text-[28px]">Administration</h1>
    @include('admin._nav')

    <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach ($indicators as $label => $value)
            <div class="carte p-4">
                <p class="text-sm text-encre-doux">{{ $label }}</p>
                <p class="mt-1 font-display text-2xl font-medium">
                    {{ str_contains($label, 'encaissés') ? \App\Support\Fcfa::format($value) : number_format($value, 0, ',', ' ') }}
                </p>
            </div>
        @endforeach
    </div>

    <h2 class="mb-3 text-xl">Dernières actions de l'administration</h2>
    <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
        @forelse ($actions as $log)
            <li class="p-4 text-sm">
                <span class="font-semibold">{{ \App\Support\AuditLabel::action($log) }}</span>
                · {{ $log->created_at->format('d/m/Y H:i') }} · par {{ $log->user?->name }}
                @if ($log->details['motif'] ?? null) · {{ $log->details['motif'] }} @endif
            </li>
        @empty
            <li class="p-4 text-encre-doux">Aucune action pour l'instant.</li>
        @endforelse
    </ul>
</x-layout>
