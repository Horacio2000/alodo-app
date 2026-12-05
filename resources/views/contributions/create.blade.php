{{-- Encaisser une cotisation en moins de 10 secondes (F-09, US-03) : membre, montant pré-rempli, valider. --}}
<x-layout title="Encaisser">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="underline">{{ $group->name }}</a></p>
    <h1 class="mb-6 text-2xl font-bold">Encaisser une cotisation</h1>

    @if ($memberships->isEmpty())
        <p class="rounded-xl bg-white p-4 shadow-sm">Ajoutez d'abord des membres au groupe.</p>
    @else
        <form method="POST" action="{{ route('contributions.store', $group) }}" class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
            @csrf
            <input type="hidden" name="client_uuid" value="{{ old('client_uuid', $clientUuid) }}">

            <div class="space-y-1">
                <label for="membership_id" class="block font-medium">Membre</label>
                {{-- Changer de membre recharge la page pour pré-remplir SON montant. --}}
                <select id="membership_id" name="membership_id" required
                        onchange="window.location = '{{ route('contributions.create', $group) }}?membre=' + this.value"
                        class="block min-h-12 w-full rounded-lg border border-gray-300 bg-white px-3">
                    <option value="" disabled @selected(! $selected)>Choisir…</option>
                    @foreach ($memberships as $m)
                        <option value="{{ $m->id }}" @selected((int) old('membership_id', $selected?->id) === $m->id)>{{ $m->user->name }}</option>
                    @endforeach
                </select>
            </div>

            <x-field name="amount_fcfa" label="Montant (FCFA)" type="number" :value="old('amount_fcfa', $suggested)"
                     min="1" step="1" inputmode="numeric" class="text-2xl font-semibold" required
                     hint="Paiement partiel ou avance : saisissez simplement le montant reçu, Alodo répartit tout seul." />

            <fieldset class="space-y-1">
                <legend class="font-medium">Moyen de paiement</legend>
                <div class="flex gap-3">
                    @foreach ($methods as $method)
                        <label class="flex min-h-12 flex-1 items-center justify-center gap-2 rounded-lg border border-gray-300 has-[:checked]:border-rouge has-[:checked]:bg-red-50">
                            <input type="radio" name="method" value="{{ $method->value }}" @checked(old('method', 'especes') === $method->value)>
                            {{ $method->label() }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <x-field name="paid_on" label="Date du paiement" type="date" :value="old('paid_on', now()->toDateString())" :max="now()->toDateString()" required />

            <x-button class="w-full text-lg">Valider</x-button>
        </form>
    @endif
</x-layout>
