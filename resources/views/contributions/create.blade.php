{{-- Encaisser une cotisation en moins de 10 secondes (F-09, US-03) : membre, montant pré-rempli, valider. --}}
<x-layout title="Enregistrer une cotisation">
    @include('partials.offline-snapshot')
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-6 text-2xl md:text-[28px]">Enregistrer une cotisation</h1>

    @if ($memberships->isEmpty())
        <p class="carte p-4">Ajoutez d'abord des membres au groupe.</p>
    @else
        {{-- data-offline-form : sans réseau, resources/js/offline.js garde la cotisation dans le téléphone. --}}
        <form method="POST" action="{{ route('contributions.store', $group) }}" class="space-y-4 carte"
              data-offline-form data-group-id="{{ $group->id }}" data-group-name="{{ $group->name }}">
            @csrf
            <input type="hidden" name="client_uuid" value="{{ old('client_uuid', $clientUuid) }}">

            <div class="space-y-2">
                <label for="membership_id" class="etiquette-champ">Membre</label>
                {{-- Changer de membre recharge la page pour pré-remplir SON montant. --}}
                <select id="membership_id" name="membership_id" required
                        onchange="window.location = '{{ route('contributions.create', $group) }}?membre=' + this.value"
                        class="champ">
                    <option value="" disabled @selected(! $selected)>Choisir…</option>
                    @foreach ($memberships as $m)
                        <option value="{{ $m->id }}" @selected((int) old('membership_id', $selected?->id) === $m->id)>{{ $m->user->name }}</option>
                    @endforeach
                </select>
            </div>

            <x-field name="amount_fcfa" label="Montant (FCFA)" type="number" :value="old('amount_fcfa', $suggested)"
                     min="1" step="1" inputmode="numeric" class="text-2xl font-semibold" required
                     hint="Paiement partiel ou avance : saisissez simplement le montant reçu, Alodo répartit tout seul." />
            @if (app(\App\Services\Commission\CommissionSchedule::class)->current($group)->paidByMembers())
                <p class="-mt-2 text-sm text-encre-doux">Le montant proposé inclut le supplément de commission du responsable (payé par tous les membres).</p>
            @endif

            <fieldset class="space-y-2">
                <legend class="etiquette-champ">Moyen de paiement</legend>
                <div class="flex gap-3">
                    @foreach ($methods as $method)
                        <label class="flex min-h-14 flex-1 items-center justify-center gap-2 rounded-xl border border-bordure bg-white has-[:checked]:border-rouge has-[:checked]:bg-rouge-clair">
                            <input type="radio" name="method" value="{{ $method->value }}" @checked(old('method', 'especes') === $method->value)>
                            {{ $method->label() }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <x-field name="paid_on" label="Date du paiement" type="date" :value="old('paid_on', now()->toDateString())" :min="$group->starts_on->toDateString()" :max="now()->toDateString()" required />

            <x-button class="w-full" loading="Enregistrement…">Valider</x-button>
        </form>
    @endif
</x-layout>
