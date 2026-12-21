{{-- Caisse sociale (F-14, RM-14 à RM-16) : solde, entrées, sorties avec motif et bénéficiaire. --}}
@use('App\Enums\OperationType')
<x-layout title="Caisse sociale">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-4 text-2xl md:text-[28px]">Caisse sociale</h1>

    <section class="mb-5 rounded-2xl bg-encre p-5 text-white">
        <p class="surtitre text-white/60">Solde disponible</p>
        <p class="mt-2 font-display text-4xl font-medium">{{ \App\Support\Fcfa::format($balance) }}</p>
        <p class="mt-2 text-sm text-white/70">
            Pour aider un membre lors d'un décès, d'un mariage, d'une naissance ou d'une maladie.
            @if ($receivesPenalties) Les pénalités payées alimentent cette caisse. @endif
        </p>
    </section>

    @if ($contribution > 0)
        {{-- RM-14 : la contribution fixe de chaque membre pour la période en cours. --}}
        <section class="mb-6 carte">
            <h2 class="font-semibold">Contributions de la période</h2>
            <p class="mb-4 text-sm text-encre-doux">
                {{ \App\Support\Fcfa::format($contribution) }} par membre, du {{ $period[0]->format('d/m/Y') }} au {{ $period[1]->subDay()->format('d/m/Y') }}.
                {{ $contributors->where('done', true)->count() }} sur {{ $contributors->count() }} à jour.
            </p>
            <form method="POST" action="{{ route('social-fund.contributions', $group) }}" class="space-y-4">
                @csrf
                <ul class="divide-y divide-bordure rounded-xl border border-bordure">
                    @foreach ($contributors as $row)
                        <li class="flex items-center justify-between gap-3 p-3">
                            @if ($canRecord && ! $row['done'])
                                <label class="flex items-center gap-3">
                                    <input type="checkbox" name="memberships[]" value="{{ $row['membership']->id }}" @checked(in_array($row['membership']->id, old('memberships', [])))>
                                    {{ $row['membership']->user->name }}
                                </label>
                            @else
                                <span>{{ $row['membership']->user->name }}</span>
                            @endif
                            @if ($row['done'])
                                <span class="pastille pastille-ok">Payé</span>
                            @elseif ($row['paid'] > 0)
                                <span class="pastille pastille-retard">{{ \App\Support\Fcfa::format($row['paid']) }} sur {{ \App\Support\Fcfa::format($contribution) }}</span>
                            @else
                                <span class="pastille pastille-retard">À payer</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($canRecord && $contributors->contains('done', false))
                    <input type="hidden" name="method" value="especes">
                    <input type="hidden" name="paid_on" value="{{ now()->toDateString() }}">
                    @error('contributions') <p class="text-sm text-rouge-texte">{{ $message }}</p> @enderror
                    @error('memberships') <p class="text-sm text-rouge-texte">{{ $message }}</p> @enderror
                    <x-button variant="sombre" class="w-full" loading="Enregistrement…">Encaisser pour les membres cochés</x-button>
                @endif
            </form>
        </section>
    @endif

    @if ($canRecord)
        <div class="mb-6 grid gap-4 md:grid-cols-2">
            <form method="POST" action="{{ route('social-fund.deposit', $group) }}" class="carte space-y-4">
                @csrf
                <h2 class="font-semibold">Entrée</h2>
                <div class="space-y-2">
                    <label for="entree_membre" class="etiquette-champ">Membre (facultatif)</label>
                    <select id="entree_membre" name="membership_id" class="champ">
                        <option value="">Don ou autre</option>
                        @foreach ($memberships as $m)
                            <option value="{{ $m->id }}" @selected((int) old('membership_id') === $m->id)>{{ $m->user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-field name="amount_fcfa" id="entree_montant" label="Montant (FCFA)" type="number" min="1" step="1" inputmode="numeric" required />
                <x-field name="note" id="entree_motif" label="Motif" placeholder="Ex. Contribution de décembre" />
                <input type="hidden" name="method" value="especes">
                <x-field name="paid_on" id="entree_date" label="Date" type="date" :value="now()->toDateString()" :min="$group->starts_on->toDateString()" :max="now()->toDateString()" required />
                @error('entree') <p class="text-sm text-rouge-texte">{{ $message }}</p> @enderror
                <x-button variant="sombre" class="w-full" loading="Enregistrement…">Enregistrer l'entrée</x-button>
            </form>

            <form method="POST" action="{{ route('social-fund.withdraw', $group) }}" class="carte space-y-4">
                @csrf
                <h2 class="font-semibold">Sortie</h2>
                <div class="space-y-2">
                    <label for="sortie_membre" class="etiquette-champ">Bénéficiaire</label>
                    <select id="sortie_membre" name="membership_id" class="champ" required>
                        <option value="" disabled selected>Choisir…</option>
                        @foreach ($memberships as $m)
                            <option value="{{ $m->id }}">{{ $m->user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-2">
                    <label for="sortie_motif" class="etiquette-champ">Motif</label>
                    <select id="sortie_motif" name="reason" class="champ" required>
                        <option value="" disabled selected>Choisir…</option>
                        @foreach ($reasons as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <x-field name="details" id="sortie_details" label="Précision (facultatif)" placeholder="Ex. Naissance de sa fille" />
                <x-field name="amount_fcfa" id="sortie_montant" label="Montant (FCFA)" type="number" min="1" :max="max(1, $balance)" step="1" inputmode="numeric" required
                         :hint="'Au plus '.\App\Support\Fcfa::format($balance).' (le solde ne peut pas devenir négatif).'" />
                <input type="hidden" name="method" value="especes">
                <x-field name="paid_on" id="sortie_date" label="Date" type="date" :value="now()->toDateString()" :min="$group->starts_on->toDateString()" :max="now()->toDateString()" required />
                @error('sortie') <p class="text-sm text-rouge-texte">{{ $message }}</p> @enderror
                <x-button class="w-full" loading="Enregistrement…">Enregistrer la sortie</x-button>
            </form>
        </div>
        @error('annulation') <p class="mb-4 rounded-xl bg-rouge-clair p-3 text-sm text-rouge-texte">{{ $message }}</p> @enderror
    @endif

    <h2 class="mb-3 text-xl">Mouvements</h2>
    <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
        @forelse ($movements as $op)
            @php($out = $op->type === OperationType::CaisseSortie)
            <li class="p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div @class(['line-through text-encre-doux' => $op->reversal])>
                        <p class="font-semibold">
                            <span @class(['pastille mr-1', 'pastille-retard' => $out, 'pastille-ok' => ! $out])>
                                {{ match ($op->type) { OperationType::CaisseSortie => 'Sortie', OperationType::PaiementPenalite => 'Pénalité', default => 'Entrée' } }}
                            </span>
                            {{ $out ? '−' : '+' }} {{ \App\Support\Fcfa::format($op->amount_fcfa) }}
                        </p>
                        <p class="text-sm text-encre-doux">
                            {{ $op->paid_on->format('d/m/Y') }}
                            @if ($op->membership) · {{ $op->membership->user->name }} @endif
                            @if ($op->note) · {{ $op->note }} @endif
                        </p>
                    </div>
                    @if ($canRecord && ! $op->reversal && $op->type !== OperationType::PaiementPenalite)
                        <details class="text-sm open:basis-full open:text-right">
                            <summary class="cursor-pointer lien">Annuler</summary>
                            <form method="POST" action="{{ route('social-fund.cancel', [$group, $op]) }}" class="mt-2 flex w-full gap-2 text-left">
                                @csrf
                                <label for="motif-{{ $op->id }}" class="sr-only">Motif</label>
                                <input id="motif-{{ $op->id }}" name="note" required minlength="3" class="champ min-h-10 min-w-0 flex-1 py-1" placeholder="Motif">
                                <button class="btn btn-danger btn-compact">OK</button>
                            </form>
                        </details>
                    @endif
                </div>
                @if ($op->reversal)
                    <p class="mt-1 text-sm text-rouge-texte">Annulée : {{ $op->reversal->note }}</p>
                @endif
            </li>
        @empty
            <li class="p-4 text-encre-doux">Aucun mouvement pour l'instant.</li>
        @endforelse
    </ul>
</x-layout>
