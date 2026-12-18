{{-- Fiche d'un groupe pour l'administration (lot 9) : activer ou désactiver l'abonnement à la main. --}}
@use('App\Models\Subscription')
@php($fcfa = fn ($n) => \App\Support\Fcfa::format($n))
@php($president = $group->memberships->first()?->user)
<x-layout :title="$group->name.' · Administration'">
    <h1 class="mb-4 text-2xl md:text-[28px]">Administration</h1>
    @include('admin._nav')

    <p class="mb-1 text-sm"><a href="{{ route('admin.groups') }}" class="font-medium text-encre-doux hover:text-encre">← Tous les groupes</a></p>
    <h2 class="mb-1 text-xl">{{ $group->name }}</h2>
    <p class="mb-5 text-sm text-encre-doux">
        {{ $group->type->label() }} · président(e) : {{ $president?->name ?? '—' }} {{ $president ? '('.$president->displayPhone().')' : '' }}
    </p>

    <section @class([
        'mb-5 rounded-2xl p-5',
        'bg-vert-clair text-vert' => $status['state'] === 'actif',
        'bg-rouge-clair text-rouge-texte' => in_array($status['state'], ['bientot', 'expire'], true),
        'bg-white border border-bordure' => $status['state'] === 'gratuit',
    ])>
        <p class="font-display text-xl font-medium">
            @switch($status['state'])
                @case('actif') Abonné jusqu'au {{ $status['endsOn']->format('d/m/Y') }} @break
                @case('bientot') Abonné jusqu'au {{ $status['endsOn']->format('d/m/Y') }} (dans {{ $status['daysLeft'] }} jour(s)) @break
                @case('expire') Abonnement terminé depuis le {{ $status['endsOn']->format('d/m/Y') }} @break
                @default Pas d'abonnement en cours (offre gratuite)
            @endswitch
        </p>
    </section>

    <div class="mb-6 grid gap-4 md:grid-cols-2">
        <form method="POST" action="{{ route('admin.groups.subscription.activate', $group) }}" class="carte space-y-4">
            @csrf
            <h3 class="font-semibold">{{ in_array($status['state'], ['actif', 'bientot'], true) ? 'Prolonger' : 'Activer' }} l'abonnement</h3>
            <p class="text-sm text-encre-doux">Pour un paiement reçu hors ligne (espèces, Mobile Money direct) ou un abonnement offert. Les mois s'ajoutent après l'abonnement en cours.</p>
            <x-field name="months" label="Durée (mois)" type="number" min="1" max="24" step="1" inputmode="numeric" :value="old('months', 1)" required />
            <x-field name="amount_fcfa" label="Montant reçu (FCFA)" type="number" min="0" step="1" inputmode="numeric" :value="old('amount_fcfa', $price)" required
                     hint="0 si l'abonnement est offert." />
            <x-field name="note" label="Note (facultatif)" placeholder="Ex. Offert pour le pilote" />
            <x-button class="w-full" loading="Activation…">Activer</x-button>
        </form>

        <form method="POST" action="{{ route('admin.groups.subscription.deactivate', $group) }}" class="carte space-y-4">
            @csrf
            <h3 class="font-semibold">Désactiver l'abonnement</h3>
            <p class="text-sm text-encre-doux">L'abonnement en cours (et les mois déjà payés d'avance) s'arrête aujourd'hui. Rien n'est supprimé : la ligne reste dans l'historique, barrée, avec le motif.</p>
            <x-field name="reason" label="Motif" placeholder="Ex. Paiement contesté" required />
            <x-button variant="sombre" class="w-full" loading="Désactivation…" :disabled="! in_array($status['state'], ['actif', 'bientot'], true)">Désactiver</x-button>
        </form>
    </div>

    {{-- Lot 11 : packs de SMS payés en Mobile Money, ajoutés à la main. --}}
    <section class="mb-6 grid gap-4 md:grid-cols-2">
        <div class="carte space-y-2">
            <h3 class="font-semibold">SMS du groupe</h3>
            <p>Inclus restant ce mois : <strong>{{ $sms['includedLeft'] }}</strong> / {{ $sms['included'] }}</p>
            <p>Crédits de packs : <strong>{{ $sms['packLeft'] }}</strong></p>
            <p class="text-sm text-encre-doux">Envoyés ce mois : {{ $sms['usedThisMonth'] }} (plafond {{ $sms['cap'] }}).
                @unless ($sms['subscribed']) Sans abonnement en cours, le groupe ne peut pas envoyer de SMS. @endunless</p>
            @if ($smsCredits->isNotEmpty())
                <ul class="divide-y divide-bordure pt-2 text-sm">
                    @foreach ($smsCredits as $credit)
                        <li class="py-2">{{ $credit->credits }} SMS · {{ \App\Support\Fcfa::format($credit->amount_fcfa) }} · le {{ $credit->created_at->format('d/m/Y') }} par {{ $credit->author?->name ?? '—' }} @if ($credit->note) · {{ $credit->note }} @endif</li>
                    @endforeach
                </ul>
            @endif
        </div>
        <form method="POST" action="{{ route('admin.groups.sms.add', $group) }}" class="carte space-y-4">
            @csrf
            <h3 class="font-semibold">Ajouter un pack de SMS</h3>
            <p class="text-sm text-encre-doux">Après réception du paiement Mobile Money. Packs proposés :
                @foreach ($packs as $pack) {{ $pack['credits'] }} SMS = {{ \App\Support\Fcfa::format($pack['price_fcfa']) }}@if (! $loop->last), @endif @endforeach.</p>
            <x-field name="credits" label="Nombre de SMS" type="number" min="1" max="5000" step="1" inputmode="numeric" :value="old('credits', $packs[0]['credits'] ?? 50)" required />
            <x-field name="amount_fcfa" label="Montant reçu (FCFA)" type="number" min="0" step="1" inputmode="numeric" :value="old('amount_fcfa', $packs[0]['price_fcfa'] ?? 0)" required />
            <x-field name="note" label="Note (facultatif)" placeholder="Ex. Payé par MTN MoMo, réf. 123456" />
            <x-button class="w-full" loading="Ajout…">Ajouter les SMS</x-button>
        </form>
    </section>

    <h3 class="mb-3 text-lg">Historique</h3>
    <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
        @forelse ($history as $sub)
            @php($cancelled = $sub->status === Subscription::CANCELLED)
            <li class="p-4">
                <p @class(['font-semibold', 'line-through text-encre-doux' => $cancelled])>
                    {{ $sub->months }} mois · {{ $fcfa($sub->amount_fcfa) }}
                    · du {{ $sub->starts_on->format('d/m/Y') }} au {{ $sub->ends_on->format('d/m/Y') }}
                </p>
                <p class="text-sm text-encre-doux">
                    {{ $sub->provider === Subscription::MANUAL ? 'Activé à la main par '.($sub->author?->name ?? '—') : 'Payé en ligne ('.$sub->provider.')' }}
                    le {{ $sub->paid_at?->format('d/m/Y') }}
                    @if ($sub->note) · {{ $sub->note }} @endif
                </p>
                @if ($cancelled)
                    <p class="mt-1 text-sm text-rouge-texte">Désactivé le {{ $sub->cancelled_at->format('d/m/Y') }} par {{ $sub->canceller?->name ?? '—' }} : {{ $sub->cancellation_reason }}</p>
                @endif
            </li>
        @empty
            <li class="p-4 text-encre-doux">Aucun abonnement pour l'instant.</li>
        @endforelse
    </ul>
</x-layout>
