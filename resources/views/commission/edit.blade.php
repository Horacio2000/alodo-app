{{-- Saisir ou modifier la commission du responsable (F-25, RM-23, RM-24, RM-27). --}}
@php
    $percentValue = $rule->enabled && $rule->mode === 'percent' ? \App\Services\Commission\CommissionRule::percent($rule->value) : '';
    $examples = [
        'fixed' => new \App\Services\Commission\CommissionRule(true, 'fixed', 2000),
        'percent' => new \App\Services\Commission\CommissionRule(true, 'percent', 500),
        'share' => new \App\Services\Commission\CommissionRule(true, 'share', 1),
    ];
@endphp
<x-layout title="Commission du responsable">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-2 text-2xl md:text-[28px]">Commission du responsable</h1>
    <p class="mb-6 text-encre-doux">
        Vous la fixez seul, sans vote. Elle est montrée à chaque membre avant qu'il rejoigne le groupe,
        et détaillée sur chaque reçu. Un changement s'applique à partir du <strong>tour {{ $effective['turn'] }}</strong>, jamais au tour en cours.
    </p>

    <form method="POST" action="{{ route('commission.update', $group) }}" class="carte space-y-6">
        @csrf
        @method('PUT')

        <fieldset class="space-y-2">
            <legend class="etiquette-champ">Percevoir une commission ?</legend>
            <div class="flex gap-3">
                @foreach (['0' => 'Non', '1' => 'Oui'] as $value => $label)
                    <label class="flex min-h-14 flex-1 items-center justify-center gap-2 rounded-xl border border-bordure bg-white has-[:checked]:border-rouge has-[:checked]:bg-rouge-clair">
                        <input type="radio" name="enabled" value="{{ $value }}" @checked(old('enabled', $rule->enabled ? '1' : '0') === $value)>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="space-y-3">
            <legend class="etiquette-champ">Combien ?</legend>
            <p class="text-sm text-encre-doux">Cagnotte d'un tour : {{ \App\Support\Fcfa::format($group->amount_fcfa * $totalShares) }} ({{ $totalShares }} mains).</p>

            <label class="flex gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                <input type="radio" name="mode" value="fixed" class="mt-1" @checked(old('mode', $rule->mode) === 'fixed')>
                <span class="flex-1 space-y-2">
                    <span class="block font-semibold">Un montant fixe par tour</span>
                    <input type="number" name="value_fixed" min="1" step="1" inputmode="numeric" class="champ" placeholder="Ex. 2 000"
                           aria-label="Montant en FCFA" value="{{ old('value_fixed', $rule->enabled && $rule->mode === 'fixed' ? $rule->value : '') }}">
                </span>
            </label>

            <label class="flex gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                <input type="radio" name="mode" value="percent" class="mt-1" @checked(old('mode', $rule->mode) === 'percent')>
                <span class="flex-1 space-y-2">
                    <span class="block font-semibold">Un pourcentage de la cagnotte</span>
                    <input type="text" name="value_percent" inputmode="decimal" class="champ" placeholder="Ex. 5 ou 2,5"
                           aria-label="Pourcentage" value="{{ old('value_percent', $percentValue) }}">
                    <span class="block text-sm text-encre-doux">Arrondi au franc inférieur.</span>
                </span>
            </label>

            <label class="flex gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                <input type="radio" name="mode" value="share" class="mt-1" @checked(old('mode', $rule->mode) === 'share')>
                <span class="flex-1 space-y-2">
                    <span class="block font-semibold">Une ou plusieurs parts (une cotisation par part)</span>
                    <input type="number" name="value_share" min="1" max="10" step="1" inputmode="numeric" class="champ" placeholder="Ex. 1"
                           aria-label="Nombre de parts" value="{{ old('value_share', $rule->enabled && $rule->mode === 'share' ? $rule->value : '') }}">
                </span>
            </label>
        </fieldset>

        <fieldset class="space-y-3">
            <legend class="etiquette-champ">Qui la paie ?</legend>
            <label class="flex gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                <input type="radio" name="payer" value="beneficiary" class="mt-1" @checked(old('payer', $rule->payer) === 'beneficiary')>
                <span>
                    <span class="block font-semibold">Le bénéficiaire du tour</span>
                    <span class="block text-sm text-encre-doux">Retenue sur la cagnotte qu'il reçoit.</span>
                </span>
            </label>
            <label class="flex gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                <input type="radio" name="payer" value="members" class="mt-1" @checked(old('payer', $rule->payer) === 'members')>
                <span>
                    <span class="block font-semibold">Tous les membres</span>
                    <span class="block text-sm text-encre-doux">Un petit supplément s'ajoute à chaque cotisation ; le bénéficiaire reçoit la cagnotte entière.</span>
                </span>
            </label>
        </fieldset>

        <div class="space-y-2">
            <label for="beneficiary_membership_id" class="etiquette-champ">Qui la perçoit ?</label>
            <select id="beneficiary_membership_id" name="beneficiary_membership_id" class="champ">
                @foreach ($receivers as $receiver)
                    <option value="{{ $receiver->id }}" @selected((int) old('beneficiary_membership_id', $rule->beneficiaryMembershipId) === $receiver->id)>
                        {{ $receiver->user->name }} ({{ $receiver->role->label() }})
                    </option>
                @endforeach
            </select>
        </div>

        {{-- L'exemple du cahier des charges, recalculé pour CE groupe. --}}
        <details class="rounded-xl bg-brume p-4 text-sm">
            <summary class="cursor-pointer font-semibold">Exemples pour ce groupe</summary>
            <table class="mt-3 w-full text-left">
                <thead class="text-encre-doux">
                    <tr><th class="py-1 font-medium">Mode</th><th class="font-medium">Commission</th><th class="font-medium">Reçu par le bénéficiaire</th><th class="font-medium">Ou supplément par main</th></tr>
                </thead>
                <tbody>
                    @foreach ($examples as $example)
                        @php($b = $example->breakdown($group->amount_fcfa, $totalShares))
                        @php($m = (new \App\Services\Commission\CommissionCalculator)->calculate($group->amount_fcfa, $totalShares, $example->mode, $example->value, 'members'))
                        <tr class="border-t border-bordure">
                            <td class="py-1">{{ $example->shortLabel() }}</td>
                            <td>{{ \App\Support\Fcfa::format($b->commission) }}</td>
                            <td>{{ \App\Support\Fcfa::format($b->net) }}</td>
                            <td>{{ \App\Support\Fcfa::format($m->supplementPerShare) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>

        <x-button class="w-full" loading="Enregistrement…">Enregistrer la commission</x-button>
    </form>
</x-layout>
