{{-- Abonnement du groupe (F-21, RM-21) : l'offre, l'échéance, le paiement par Mobile Money. --}}
@php($fcfa = fn ($n) => \App\Support\Fcfa::format($n))
<x-layout title="Abonnement">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-4 text-2xl md:text-[28px]">Abonnement Alodo</h1>

    <section @class([
        'mb-5 rounded-2xl p-5',
        'bg-vert-clair text-vert' => $status['state'] === 'actif',
        'bg-rouge-clair text-rouge-texte' => in_array($status['state'], ['bientot', 'expire'], true),
        'bg-white border border-bordure' => $status['state'] === 'gratuit',
    ])>
        <p class="font-display text-2xl font-medium">
            @switch($status['state'])
                @case('actif') Abonnement actif jusqu'au {{ $status['endsOn']->format('d/m/Y') }} @break
                @case('bientot') Votre abonnement se termine dans {{ $status['daysLeft'] }} jour(s) @break
                @case('expire') Votre abonnement est terminé depuis le {{ $status['endsOn']->format('d/m/Y') }} @break
                @default Offre gratuite
            @endswitch
        </p>
        <p class="mt-2 text-sm">
            Un abonnement par groupe ({{ $fcfa($price) }} par mois). Il est payé à part, par Mobile Money :
            Alodo ne prélève jamais rien sur la cagnotte.
            @if ($freeMax !== null && $status['state'] !== 'actif' && $status['state'] !== 'bientot')
                Sans abonnement, le groupe est limité à {{ $freeMax }} membres actifs.
            @endif
        </p>
    </section>

    @if (! $onlinePayment)
        {{-- PAYMENT_GATEWAY=manuel (lot 9) : l'équipe Alodo active l'abonnement à la main. --}}
        <p class="carte mb-6 p-4 text-encre-doux">Le paiement en ligne n'est pas encore ouvert. Pour activer ou prolonger l'abonnement, contactez l'équipe Alodo : elle l'active pour vous.</p>
    @else
    <form method="POST" action="{{ route('subscription.store', $group) }}" class="carte mb-6 space-y-5">
        @csrf
        <fieldset class="space-y-3">
            <legend class="etiquette-champ">{{ $status['state'] === 'gratuit' ? 'S\'abonner pour' : 'Prolonger de' }}</legend>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ($durations as $months)
                    <label class="flex flex-col items-center justify-center gap-1 rounded-xl border border-bordure bg-white p-4 has-[:checked]:border-rouge has-[:checked]:bg-rouge-clair">
                        <input type="radio" name="months" value="{{ $months }}" class="sr-only" @checked((int) old('months', $durations[0]) === $months)>
                        <span class="font-semibold">{{ $months }} mois</span>
                        <span class="text-sm text-encre-doux">{{ $fcfa($months * $price) }}</span>
                    </label>
                @endforeach
            </div>
            @if ($status['endsOn'] && $status['state'] !== 'expire')
                <p class="text-sm text-encre-doux">Les nouveaux mois s'ajoutent après le {{ $status['endsOn']->format('d/m/Y') }} : rien n'est perdu.</p>
            @endif
        </fieldset>

        <x-field name="phone" label="Numéro Mobile Money qui paie" type="tel" inputmode="tel" :value="old('phone', $phone)" required
                 hint="Vous confirmerez le paiement sur ce téléphone." />
        @error('months') <p class="text-sm text-rouge-texte">{{ $message }}</p> @enderror

        <x-button class="w-full" loading="Ouverture du paiement…">Payer par Mobile Money</x-button>
    </form>
    @endif

    @if ($history->isNotEmpty())
        <h2 class="mb-3 text-xl">Paiements</h2>
        <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
            @foreach ($history as $sub)
                <li class="flex items-center justify-between gap-3 p-4">
                    <div>
                        <p class="font-semibold">{{ $sub->months }} mois · {{ $fcfa($sub->amount_fcfa) }}</p>
                        <p class="text-sm text-encre-doux">Du {{ $sub->starts_on->format('d/m/Y') }} au {{ $sub->ends_on->format('d/m/Y') }} · payé le {{ $sub->paid_at->format('d/m/Y') }}</p>
                    </div>
                    <span class="text-sm text-encre-doux">{{ $sub->provider === \App\Models\Subscription::MANUAL ? 'Activé par Alodo' : $sub->reference }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Lot 11 : SMS du groupe. 0 en offre gratuite, un quota inclus avec l'abonnement, puis des packs. --}}
    <section id="sms" class="mt-6">
        <h2 class="mb-3 text-xl">SMS du groupe</h2>
        <div class="carte space-y-3">
            <p class="text-sm text-encre-doux">
                Les reçus et rappels partent gratuitement par WhatsApp. Les SMS servent aux membres sans WhatsApp.
            </p>
            @if ($sms['subscribed'])
                <ul class="space-y-1">
                    <li>Inclus avec l'abonnement : <strong>{{ $sms['includedLeft'] }}</strong> sur {{ $sms['included'] }} ce mois-ci</li>
                    <li>Crédits de packs : <strong>{{ $sms['packLeft'] }}</strong></li>
                    <li class="text-sm text-encre-doux">Plafond de sécurité : {{ $sms['cap'] }} SMS par mois ({{ $sms['usedThisMonth'] }} envoyés).</li>
                </ul>
                <h3 class="pt-2 font-semibold">Acheter un pack</h3>
                <p class="text-sm text-encre-doux">Écrivez-nous sur WhatsApp : vous payez par Mobile Money et nous ajoutons les SMS à votre groupe.</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($packs as $pack)
                        <a href="{{ $pack['url'] }}" target="_blank" rel="noopener" class="flex items-center justify-between rounded-xl border border-bordure p-4 hover:border-encre">
                            <span class="font-semibold">{{ $pack['credits'] }} SMS</span>
                            <span>{{ $fcfa($pack['price_fcfa']) }}</span>
                        </a>
                    @endforeach
                </div>
            @else
                <p>Offre gratuite : pas de SMS. Avec l'abonnement, {{ config('alodo.sms.groups.included_per_month') }} SMS sont inclus chaque mois, et vous pouvez acheter des packs.</p>
            @endif
        </div>
    </section>
</x-layout>
