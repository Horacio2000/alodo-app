<x-layout title="Ordre des tours">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-2 text-2xl md:text-[28px]">Ordre des tours</h1>
    <p class="mb-6 text-encre-doux">{{ $slotCount }} main(s), donc {{ $slotCount }} tours. Un tour par {{ $group->frequency === \App\Enums\Frequency::Mensuelle ? 'mois' : ($group->frequency === \App\Enums\Frequency::Hebdomadaire ? 'semaine' : 'jour') }} à partir du {{ $group->starts_on->translatedFormat('j F Y') }}.</p>

    @if ($cycle)
        <section class="mb-6 carte">
            <h2 class="mb-3 font-semibold">Calendrier actuel (cycle {{ $cycle->number }})</h2>
            <ol class="space-y-2">
                @foreach ($cycle->turns as $turn)
                    <li>{{ $turn->position }}. {{ $turn->membership->user->name }} · {{ $turn->due_on->translatedFormat('j F Y') }}</li>
                @endforeach
            </ol>
        </section>
    @endif

    @php($open = $cycle ? $cycle->turns->whereNull('paid_out_at') : collect())
    @if ($open->pluck('membership_id')->unique()->count() >= 2)
        {{-- F-08 : deux membres échangent leur tour, avec l'accord du président. Seuls les bénéficiaires changent : dates et positions restent. --}}
        <form method="POST" action="{{ route('turns.swap', $group) }}" class="mb-6 carte space-y-4">
            @csrf
            <h2 class="font-semibold">Échanger deux tours</h2>
            <p class="text-sm text-encre-doux">Quand deux membres sont d'accord pour échanger leur tour. Les dates ne bougent pas : seuls les bénéficiaires changent. Un tour déjà versé ne s'échange plus.</p>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach (['first_turn_id' => 'Premier tour', 'second_turn_id' => 'Second tour'] as $field => $label)
                    <div class="space-y-2">
                        <label for="{{ $field }}" class="etiquette-champ">{{ $label }}</label>
                        <select id="{{ $field }}" name="{{ $field }}" class="champ" required>
                            <option value="" disabled @selected(! old($field))>Choisir…</option>
                            @foreach ($open as $turn)
                                <option value="{{ $turn->id }}" @selected((int) old($field) === $turn->id)>Tour {{ $turn->position }} · {{ $turn->membership->user->name }} · {{ $turn->due_on->translatedFormat('j M') }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <x-field name="reason" label="Motif" placeholder="Ex. Yao a un mariage en mars" required />
            @error('swap') <p class="text-sm text-rouge-texte">{{ $message }}</p> @enderror
            @error('second_turn_id') <p class="text-sm text-rouge-texte">{{ $message }}</p> @enderror
            <x-button variant="sombre" class="w-full" loading="Échange…">Échanger</x-button>
        </form>
    @endif

    @if ($swaps->isNotEmpty())
        <section class="mb-6 carte">
            <h2 class="mb-3 font-semibold">Historique des échanges</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($swaps as $log)
                    <li>
                        <span class="font-medium">{{ $log->created_at->format('d/m/Y') }}</span> ·
                        {{ $log->details['tours'] ?? '' }} : {{ $log->details['membres'] ?? '' }}
                        @if (! empty($log->details['motif'])) · {{ $log->details['motif'] }} @endif
                        <span class="text-encre-doux">(par {{ $log->user?->name ?? '—' }})</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (! $canRegenerate)
        <p class="carte p-4 text-encre-doux">Le cycle a commencé : l'ordre est figé jusqu'à sa fin (RM-07). Deux membres peuvent toujours échanger leur tour.</p>
    @elseif ($slotCount < 2)
        <p class="carte p-4 text-encre-doux">Ajoutez au moins deux membres (ou deux mains) avant de tirer les tours.</p>
    @else
        @if ($cycle)
            <p class="mb-4 text-sm text-amber-800">Le cycle n'a pas commencé : vous pouvez encore refaire l'ordre.</p>
        @endif

        <form method="POST" action="{{ route('turns.store', $group) }}" class="mb-6 carte">
            @csrf
            <input type="hidden" name="mode" value="tirage">
            <h2 class="mb-2 font-semibold">Tirage au sort</h2>
            <p class="mb-4 text-sm text-encre-doux">Alodo mélange les mains au hasard, de façon équitable.</p>
            <x-button class="w-full">Tirer au sort</x-button>
        </form>

        <form method="POST" action="{{ route('turns.store', $group) }}" class="carte">
            @csrf
            <input type="hidden" name="mode" value="manuel">
            <h2 class="mb-2 font-semibold">Ordre manuel</h2>
            <p class="mb-4 text-sm text-encre-doux">Choisissez qui reçoit à chaque tour. Chaque membre doit apparaître autant de fois qu'il a de mains.</p>
            <div class="mb-4 space-y-2">
                @for ($i = 0; $i < $slotCount; $i++)
                    <div class="flex items-center gap-3">
                        <label for="order_{{ $i }}" class="w-16 shrink-0 font-medium">Tour {{ $i + 1 }}</label>
                        <select id="order_{{ $i }}" name="order[{{ $i }}]" class="champ flex-1">
                            @foreach ($memberships as $m)
                                <option value="{{ $m->id }}" @selected((int) old("order.$i") === $m->id)>{{ $m->user->name }}{{ $m->shares > 1 ? " ({$m->shares} mains)" : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                @endfor
            </div>
            <x-button class="w-full">Enregistrer cet ordre</x-button>
        </form>
    @endif
</x-layout>
