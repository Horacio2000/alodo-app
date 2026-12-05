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
    $shown = $operations->whereIn('type', [OperationType::Cotisation, OperationType::Versement, OperationType::Commission]);
@endphp
<ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
    {{-- Les annulations et les suppléments s'affichent avec leur cotisation, pas sur une ligne à part. --}}
    @forelse ($shown as $op)
        @php($supplement = $op->type === OperationType::Cotisation ? $op->related->where('type', OperationType::SupplementCommission)->sum('amount_fcfa') : 0)
        <li class="p-4">
            <div class="flex items-center justify-between gap-3">
                <div @class(['line-through text-encre-doux' => $op->reversal])>
                    <p class="font-semibold">
                        @if ($op->type === OperationType::Versement)
                            <span class="pastille pastille-ok mr-1">Cagnotte reçue</span>
                        @elseif ($op->type === OperationType::Commission)
                            <span class="pastille pastille-neutre mr-1">Commission perçue</span>
                        @endif
                        {{ \App\Support\Fcfa::format($op->amount_fcfa + $supplement) }}
                    </p>
                    <p class="text-sm text-encre-doux">
                        {{ $op->paid_on->format('d/m/Y') }}{{ $op->method ? ' · '.$op->method->label() : '' }}
                        @if ($supplement > 0) · dont {{ \App\Support\Fcfa::format($supplement) }} de supplément commission @endif
                        @if ($op->type !== OperationType::Cotisation && $op->note) · {{ $op->note }} @endif
                    </p>
                </div>
                @if ($canRecord && $op->type === OperationType::Cotisation)
                    <a href="{{ route('operations.receipt', [$group, $op]) }}" class="text-sm lien">Reçu</a>
                @elseif ($canRecord && $op->type === OperationType::Versement)
                    <a href="{{ route('payouts.receipt', [$group, $op]) }}" class="text-sm lien">Reçu</a>
                @elseif ($receiptUrl && $op->type !== OperationType::Commission)
                    <a href="{{ $receiptUrl($op) }}" class="text-sm lien">Reçu</a>
                @endif
            </div>
            @if ($op->reversal)
                <p class="mt-1 text-sm text-rouge-texte">Annulée : {{ $op->reversal->note }}</p>
            @endif
        </li>
    @empty
        <li class="p-4 text-encre-doux">Aucun paiement pour l'instant.</li>
    @endforelse
</ul>
