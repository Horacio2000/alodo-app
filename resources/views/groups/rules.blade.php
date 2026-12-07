{{-- Règles du groupe ajustées par le président : pénalité (RM-10), délai de grâce, caisse sociale (F-14, RM-13). --}}
<x-layout title="Règles du groupe">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-2 text-2xl md:text-[28px]">Règles du groupe</h1>
    <p class="mb-6 text-encre-doux">Chaque changement est inscrit au journal du groupe.</p>

    <form method="POST" action="{{ route('rules.update', $group) }}" class="carte space-y-6">
        @csrf
        @method('PUT')

        <fieldset class="space-y-3">
            <legend class="etiquette-champ">Pénalité de retard</legend>
            <p class="text-sm text-encre-doux">Appliquée automatiquement chaque nuit, une seule fois par échéance non réglée à la fin du délai de grâce.</p>

            <label class="flex gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                <input type="radio" name="penalty_kind" value="none" class="mt-1" @checked(old('penalty_kind', $kind) === 'none')>
                <span class="font-semibold">Pas de pénalité</span>
            </label>

            <label class="flex gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                <input type="radio" name="penalty_kind" value="fixed" class="mt-1" @checked(old('penalty_kind', $kind) === 'fixed')>
                <span class="flex-1 space-y-2">
                    <span class="block font-semibold">Un montant fixe</span>
                    <input type="number" name="penalty_fcfa" min="1" step="1" inputmode="numeric" class="champ" placeholder="Ex. 500"
                           aria-label="Montant de la pénalité en FCFA" value="{{ old('penalty_fcfa', $kind === 'fixed' ? $group->rule('penalty_fcfa') : '') }}">
                </span>
            </label>

            <label class="flex gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                <input type="radio" name="penalty_kind" value="percent" class="mt-1" @checked(old('penalty_kind', $kind) === 'percent')>
                <span class="flex-1 space-y-2">
                    <span class="block font-semibold">Un pourcentage de l'échéance</span>
                    <input type="number" name="penalty_percent" min="1" max="100" step="1" inputmode="numeric" class="champ" placeholder="Ex. 10"
                           aria-label="Pourcentage" value="{{ old('penalty_percent', $kind === 'percent' ? $group->rule('penalty_percent') : '') }}">
                    <span class="block text-sm text-encre-doux">Calculé sur ce que doit le membre à chaque échéance (selon ses mains).</span>
                </span>
            </label>
            @error('penalty_fcfa') <p class="text-sm text-rouge-texte">{{ $message }}</p> @enderror
            @error('penalty_percent') <p class="text-sm text-rouge-texte">{{ $message }}</p> @enderror
        </fieldset>

        <x-field name="grace_days" label="Délai de grâce (jours)" type="number" :value="old('grace_days', $group->rule('grace_days', 0))"
                 min="0" max="60" step="1" inputmode="numeric" required
                 hint="Nombre de jours après l'échéance avant que la pénalité s'applique." />

        <fieldset class="space-y-3">
            <legend class="etiquette-champ">Caisse sociale</legend>
            <label class="flex items-start gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                <input type="hidden" name="social_fund_enabled" value="0">
                <input type="checkbox" name="social_fund_enabled" value="1" class="mt-1" @checked(old('social_fund_enabled', $group->rule('social_fund_enabled')))>
                <span>
                    <span class="block font-semibold">Activer la caisse sociale</span>
                    <span class="block text-sm text-encre-doux">Une réserve commune pour aider un membre : décès, mariage, naissance, maladie.</span>
                </span>
            </label>
            <label class="flex items-start gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                <input type="hidden" name="penalties_to_social_fund" value="0">
                <input type="checkbox" name="penalties_to_social_fund" value="1" class="mt-1" @checked(old('penalties_to_social_fund', $group->rule('penalties_to_social_fund')))>
                <span>
                    <span class="block font-semibold">Les pénalités payées vont dans la caisse sociale</span>
                    <span class="block text-sm text-encre-doux">Sinon, elles restent dans la caisse générale du groupe.</span>
                </span>
            </label>
            <x-field name="social_fund_fcfa" label="Contribution de chaque membre par période (FCFA)" type="number"
                     :value="old('social_fund_fcfa', $group->rule('social_fund_fcfa', 0) ?: '')" min="0" step="1" inputmode="numeric" placeholder="Ex. 500"
                     hint="Facultatif. Laissez vide si la caisse ne reçoit que des dons et les pénalités." />
        </fieldset>

        @if ($group->type === \App\Enums\GroupType::Rotative)
            <fieldset class="space-y-3">
                <legend class="etiquette-champ">Bénéficiaire en retard</legend>
                <label class="flex items-start gap-3 rounded-xl border border-bordure p-4 has-[:checked]:border-encre">
                    <input type="hidden" name="withhold_arrears" value="0">
                    <input type="checkbox" name="withhold_arrears" value="1" class="mt-1" @checked(old('withhold_arrears', $group->rule('withhold_arrears')))>
                    <span>
                        <span class="block font-semibold">Retenir son retard sur la cagnotte</span>
                        <span class="block text-sm text-encre-doux">Si le bénéficiaire du tour doit encore des cotisations ou des pénalités, Alodo les retient sur ce qu'il reçoit. Sinon, il reçoit la cagnotte entière et reste redevable.</span>
                    </span>
                </label>
            </fieldset>
        @endif

        <x-button class="w-full" loading="Enregistrement…">Enregistrer les règles</x-button>
    </form>
</x-layout>
