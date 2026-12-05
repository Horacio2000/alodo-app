<x-layout title="Ordre des tours">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="underline">{{ $group->name }}</a></p>
    <h1 class="mb-2 text-2xl font-bold">Ordre des tours</h1>
    <p class="mb-6 text-gray-700">{{ $slotCount }} main(s), donc {{ $slotCount }} tours. Un tour par {{ $group->frequency === \App\Enums\Frequency::Mensuelle ? 'mois' : ($group->frequency === \App\Enums\Frequency::Hebdomadaire ? 'semaine' : 'jour') }} à partir du {{ $group->starts_on->translatedFormat('j F Y') }}.</p>

    @if ($cycle)
        <section class="mb-6 rounded-xl bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-semibold">Calendrier actuel (cycle {{ $cycle->number }})</h2>
            <ol class="space-y-1">
                @foreach ($cycle->turns as $turn)
                    <li>{{ $turn->position }}. {{ $turn->membership->user->name }} · {{ $turn->due_on->translatedFormat('j F Y') }}</li>
                @endforeach
            </ol>
        </section>
    @endif

    @if (! $canRegenerate)
        <p class="rounded-xl bg-white p-4 text-gray-700 shadow-sm">Le cycle a commencé : l'ordre est figé jusqu'à sa fin (RM-07).</p>
    @elseif ($slotCount < 2)
        <p class="rounded-xl bg-white p-4 text-gray-700 shadow-sm">Ajoutez au moins deux membres (ou deux mains) avant de tirer les tours.</p>
    @else
        @if ($cycle)
            <p class="mb-4 text-sm text-amber-800">Le cycle n'a pas commencé : vous pouvez encore refaire l'ordre.</p>
        @endif

        <form method="POST" action="{{ route('turns.store', $group) }}" class="mb-6 rounded-xl bg-white p-5 shadow-sm">
            @csrf
            <input type="hidden" name="mode" value="tirage">
            <h2 class="mb-2 font-semibold">Tirage au sort</h2>
            <p class="mb-4 text-sm text-gray-700">Alodo mélange les mains au hasard, de façon équitable.</p>
            <x-button class="w-full">Tirer au sort</x-button>
        </form>

        <form method="POST" action="{{ route('turns.store', $group) }}" class="rounded-xl bg-white p-5 shadow-sm">
            @csrf
            <input type="hidden" name="mode" value="manuel">
            <h2 class="mb-2 font-semibold">Ordre manuel</h2>
            <p class="mb-4 text-sm text-gray-700">Choisissez qui reçoit à chaque tour. Chaque membre doit apparaître autant de fois qu'il a de mains.</p>
            <div class="mb-4 space-y-2">
                @for ($i = 0; $i < $slotCount; $i++)
                    <div class="flex items-center gap-3">
                        <label for="order_{{ $i }}" class="w-16 shrink-0 font-medium">Tour {{ $i + 1 }}</label>
                        <select id="order_{{ $i }}" name="order[{{ $i }}]" class="min-h-12 flex-1 rounded-lg border border-gray-300 bg-white px-3">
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
