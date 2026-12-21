{{-- Verser la cagnotte au bénéficiaire du tour (F-13), avec le détail de la commission (RM-26). --}}
<x-layout title="Verser la cagnotte">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-6 text-2xl md:text-[28px]">Verser la cagnotte</h1>

    @if ($turn === null)
        <p class="carte p-4 text-encre-doux">
            @if ($turnsCount === 0)
                Les tours ne sont pas encore tirés.
            @else
                Tous les tours de ce cycle ont été versés. Bravo !
            @endif
        </p>
    @else
        <section class="mb-5 rounded-2xl bg-encre p-5 text-white">
            <p class="surtitre text-white/60">Tour {{ $turn->position }} sur {{ $turnsCount }} · {{ $turn->due_on->translatedFormat('l j F') }}</p>
            <div class="mt-3 flex items-center gap-3">
                <x-avatar :user="$turn->membership->user" />
                <p class="text-lg font-semibold">{{ $turn->membership->user->name }}</p>
            </div>
            <dl class="mt-4 space-y-1">
                <div class="flex justify-between gap-3"><dt class="text-white/70">Cagnotte</dt><dd>{{ \App\Support\Fcfa::format($breakdown->gross) }}</dd></div>
                @if ($breakdown->commission > 0)
                    <div class="flex justify-between gap-3">
                        <dt class="text-white/70">Commission ({{ $rule->shortLabel() }})</dt>
                        <dd>{{ $rule->paidByMembers() ? 'payée par les membres : ' : '− ' }}{{ \App\Support\Fcfa::format($breakdown->commission) }}</dd>
                    </div>
                @endif
                @if ($withheld > 0)
                    {{-- RM-09 : le bénéficiaire est en retard et le groupe a choisi la retenue automatique. --}}
                    <div class="flex justify-between gap-3">
                        <dt class="text-white/70">Retenue pour son retard</dt>
                        <dd>− {{ \App\Support\Fcfa::format($withheld) }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-3 border-t border-white/15 pt-2 text-lg font-semibold">
                    <dt>À remettre</dt><dd>{{ \App\Support\Fcfa::format($breakdown->net - $withheld) }}</dd>
                </div>
            </dl>
        </section>

        <form method="POST" action="{{ route('payouts.store', $group) }}" class="carte space-y-4">
            @csrf
            <input type="hidden" name="turn_id" value="{{ $turn->id }}">

            <fieldset class="space-y-2">
                <legend class="etiquette-champ">Remis comment ?</legend>
                <div class="flex gap-3">
                    @foreach ($methods as $method)
                        <label class="flex min-h-14 flex-1 items-center justify-center gap-2 rounded-xl border border-bordure bg-white has-[:checked]:border-rouge has-[:checked]:bg-rouge-clair">
                            <input type="radio" name="method" value="{{ $method->value }}" @checked(old('method', 'especes') === $method->value)>
                            {{ $method->label() }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <x-field name="paid_on" label="Date du versement" type="date" :value="old('paid_on', now()->toDateString())" :min="$group->starts_on->toDateString()" :max="now()->toDateString()" required />

            @if ($withheld > 0)
                <p class="text-sm text-encre-doux">La retenue est enregistrée comme un paiement de {{ $turn->membership->user->name }} : elle règle d'abord son retard, puis ses pénalités.</p>
            @endif
            <p class="text-sm text-encre-doux">Le versement ne se modifie plus ensuite. Le tour suivant commencera aussitôt.</p>
            <x-button class="w-full" loading="Enregistrement…">Confirmer le versement</x-button>
        </form>
    @endif
</x-layout>
