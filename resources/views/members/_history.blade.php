{{--
    Historique d'un membre : ses cotisations, et les cagnottes ou commissions qu'il a reçues.
    Une cotisation annulée reste visible, barrée (RM-04). Le supplément de commission payé
    avec une cotisation est affiché dans la même ligne (RM-26).
--}}
@use('App\Enums\OperationType')
@php
    $canRecord = $canRecord ?? false;
    // Espace membre : fonction qui donne l'adresse du reçu (sinon, pas de lien).
    $receiptUrl = $receiptUrl ?? null;
    $duplicates = $duplicates ?? [];
    $shown = $operations->whereIn('type', [
        OperationType::Cotisation, OperationType::Versement, OperationType::Commission,
        OperationType::Penalite, OperationType::CaisseEntree, OperationType::CaisseSortie,
    ]);
@endphp
<ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
    {{-- Les annulations et les suppléments s'affichent avec leur cotisation, pas sur une ligne à part. --}}
    @forelse ($shown as $op)
        @php($supplement = $op->type === OperationType::Cotisation ? $op->related->where('type', OperationType::SupplementCommission)->sum('amount_fcfa') : 0)
        @php($penaltyPaid = $op->type === OperationType::Cotisation ? $op->related->where('type', OperationType::PaiementPenalite)->sum('amount_fcfa') : 0)
        <li class="p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div @class(['line-through text-encre-doux' => $op->reversal])>
                    <p class="font-semibold">
                        @if ($op->type === OperationType::Versement)
                            <span class="pastille pastille-ok mr-1">Cagnotte reçue</span>
                        @elseif ($op->type === OperationType::Commission)
                            <span class="pastille pastille-neutre mr-1">Commission perçue</span>
                        @elseif ($op->type === OperationType::Penalite)
                            <span class="pastille pastille-retard mr-1">Pénalité</span>
                        @elseif ($op->type === OperationType::CaisseEntree)
                            <span class="pastille pastille-neutre mr-1">Caisse sociale</span>
                        @elseif ($op->type === OperationType::CaisseSortie)
                            <span class="pastille pastille-ok mr-1">Aide caisse sociale</span>
                        @endif
                        {{ \App\Support\Fcfa::format($op->amount_fcfa + $supplement + $penaltyPaid) }}
                    </p>
                    <p class="text-sm text-encre-doux">
                        {{ $op->paid_on->format('d/m/Y') }}{{ $op->method ? ' · '.$op->method->label() : '' }}
                        @if ($supplement > 0) · dont {{ \App\Support\Fcfa::format($supplement) }} de supplément commission @endif
                        @if ($penaltyPaid > 0) · dont {{ \App\Support\Fcfa::format($penaltyPaid) }} de pénalités @endif
                        @if ($op->note) · {{ $op->note }} @endif
                    </p>
                </div>
                @if ($canRecord && $op->type === OperationType::Cotisation)
                    <a href="{{ route('operations.receipt', [$group, $op]) }}" class="text-sm lien">Reçu</a>
                @elseif ($canRecord && $op->type === OperationType::Versement)
                    <a href="{{ route('payouts.receipt', [$group, $op]) }}" class="text-sm lien">Reçu</a>
                @elseif ($canRecord && $op->type === OperationType::Penalite && ! $op->reversal)
                    {{-- RM-12 : le trésorier annule une pénalité avec un motif. --}}
                    <details class="text-sm open:basis-full open:text-right">
                        <summary class="cursor-pointer lien">Annuler</summary>
                        <form method="POST" action="{{ route('penalties.cancel', [$group, $op]) }}" class="mt-2 flex w-full gap-2 text-left">
                            @csrf
                            <label for="motif-penalite-{{ $op->id }}" class="sr-only">Motif</label>
                            <input id="motif-penalite-{{ $op->id }}" name="note" required minlength="3" class="champ min-h-10 min-w-0 flex-1 py-1" placeholder="Motif">
                            <button class="btn btn-danger btn-compact">OK</button>
                        </form>
                    </details>
                @elseif ($receiptUrl && in_array($op->type, [OperationType::Cotisation, OperationType::Versement], true))
                    <a href="{{ $receiptUrl($op) }}" class="text-sm lien">Reçu</a>
                @endif
            </div>
            @if ($op->reversal)
                <p class="mt-1 text-sm text-rouge-texte">Annulée : {{ $op->reversal->note }}</p>
            @elseif (in_array($op->id, $duplicates, true))
                <p class="mt-1 text-sm text-rouge-texte">
                    <span class="pastille pastille-retard">Doublon probable</span>
                    Même montant, même jour qu'une autre cotisation. Si c'est une erreur, annulez celle en trop depuis son reçu.
                </p>
            @endif
        </li>
    @empty
        <li class="p-4 text-encre-doux">Aucun paiement pour l'instant.</li>
    @endforelse
</ul>
