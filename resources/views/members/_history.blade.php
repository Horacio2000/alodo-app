{{-- Historique des cotisations d'un membre. Une cotisation annulée reste visible, barrée (RM-04). --}}
@php($canRecord = $canRecord ?? false)
<ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
    {{-- Les annulations s'affichent sous la cotisation qu'elles visent, pas sur une ligne à part. --}}
    @forelse ($operations->where('type', \App\Enums\OperationType::Cotisation) as $op)
        <li class="p-4">
            <div class="flex items-center justify-between gap-3">
                <div @class(['line-through text-encre-doux' => $op->reversal])>
                    <p class="font-semibold">{{ \App\Support\Fcfa::format($op->amount_fcfa) }}</p>
                    <p class="text-sm text-encre-doux">{{ $op->paid_on->format('d/m/Y') }} · {{ $op->method->label() }}</p>
                </div>
                @if ($canRecord)
                    <a href="{{ route('operations.receipt', [$group, $op]) }}" class="text-sm lien">Reçu</a>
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
