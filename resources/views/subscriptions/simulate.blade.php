{{-- Page de paiement SIMULÉ : n'existe qu'en développement, à la place de la page de l'agrégateur. --}}
<x-layout title="Paiement simulé">
    <div class="mb-4 rounded-2xl border border-sable bg-[#FBF7EF] px-4 py-3">
        <strong>Mode développement :</strong> aucun argent ne circule. En production, cette étape se passe chez l'agrégateur Mobile Money.
    </div>
    <h1 class="mb-4 text-2xl md:text-[28px]">Confirmer le paiement</h1>
    <p class="carte mb-5 p-4">
        {{ $subscription->group->name }} · {{ $subscription->months }} mois ·
        <strong>{{ \App\Support\Fcfa::format($subscription->amount_fcfa) }}</strong><br>
        <span class="text-sm text-encre-doux">Numéro : {{ \App\Support\Phone::display($subscription->phone) }} · Référence {{ $subscription->reference }}</span>
    </p>
    <form method="POST" action="{{ route('subscription.confirm', $subscription->reference) }}">
        @csrf
        <x-button class="w-full" loading="Vérification…">Simuler un paiement réussi</x-button>
    </form>
</x-layout>
