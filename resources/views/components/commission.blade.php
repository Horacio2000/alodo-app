{{--
    La commission du responsable, telle que les membres doivent la voir (RM-25, RM-27) :
    la règle du tour en cours, un changement à venir, et l'historique des modifications.
    Exemple : <x-commission :group="$group" />    ou :history="false" pour la version courte.
--}}
@props(['group', 'history' => true])
@php
    $schedule = app(\App\Services\Commission\CommissionSchedule::class);
    $current = $schedule->current($group);
    $pending = $schedule->pending($group);
    $changes = $history ? $schedule->history($group)->reverse() : collect();
    $describe = fn ($rules) => \App\Services\Commission\CommissionRule::fromArray($rules['commission'] ?? null)->describe($group->amount_fcfa);
@endphp
<div {{ $attributes }}>
    <p>{{ $current->describe($group->amount_fcfa) }}.</p>

    @if ($pending)
        <p class="mt-2 rounded-xl bg-sable/60 px-3 py-2 text-sm">
            <strong>À partir du tour {{ $pending->effective_turn }}</strong> : {{ $describe($pending->new_rules) }}.
        </p>
    @endif

    @if ($changes->isNotEmpty())
        <details class="mt-3 text-sm">
            <summary class="cursor-pointer font-semibold">Historique des modifications ({{ $changes->count() }})</summary>
            <ul class="mt-2 space-y-2">
                @foreach ($changes as $change)
                    <li class="border-l-2 border-bordure pl-3">
                        <p class="text-encre-doux">
                            {{ $change->created_at->format('d/m/Y') }} par {{ $change->author->name }},
                            effet au tour {{ $change->effective_turn }}{{ $change->effective_cycle > 1 ? ' du cycle '.$change->effective_cycle : '' }}
                        </p>
                        <p>Avant : {{ $describe($change->old_rules) }}</p>
                        <p>Après : {{ $describe($change->new_rules) }}</p>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
</div>
