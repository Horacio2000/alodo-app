<x-layout title="Nouveau groupe">
    <h1 class="mb-6 text-2xl font-bold">Nouveau groupe</h1>

    <form method="POST" action="{{ route('groups.store') }}" class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        @csrf

        <x-field name="name" label="Nom du groupe" :value="old('name')" maxlength="120" required />

        <div class="space-y-1">
            <label for="type" class="block font-medium">Modèle</label>
            <select id="type" name="type" class="block min-h-12 w-full rounded-lg border border-gray-300 bg-white px-3" required>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            <p class="text-sm text-gray-600">Le modèle pré-remplit les règles (pénalité, délai de grâce...).</p>
        </div>

        <x-field name="amount_fcfa" label="Cotisation (FCFA)" type="number" :value="old('amount_fcfa')"
                 min="100" step="1" inputmode="numeric" required />

        <div class="space-y-1">
            <label for="frequency" class="block font-medium">Fréquence</label>
            <select id="frequency" name="frequency" class="block min-h-12 w-full rounded-lg border border-gray-300 bg-white px-3" required>
                @foreach ($frequencies as $frequency)
                    <option value="{{ $frequency->value }}" @selected(old('frequency', 'mensuelle') === $frequency->value)>{{ $frequency->label() }}</option>
                @endforeach
            </select>
        </div>

        <x-field name="starts_on" label="Date de début" type="date" :value="old('starts_on', now()->toDateString())" required />

        @if ($mutuelles->isNotEmpty())
            <div class="space-y-1">
                <label for="mutuelle_id" class="block font-medium">Mutuelle (facultatif)</label>
                <select id="mutuelle_id" name="mutuelle_id" class="block min-h-12 w-full rounded-lg border border-gray-300 bg-white px-3">
                    <option value="">Aucune</option>
                    @foreach ($mutuelles as $mutuelle)
                        <option value="{{ $mutuelle->id }}" @selected((int) old('mutuelle_id', $selectedMutuelle) === $mutuelle->id)>{{ $mutuelle->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <x-button>Créer le groupe</x-button>
    </form>
</x-layout>
