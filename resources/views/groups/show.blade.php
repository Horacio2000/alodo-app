{{-- Tableau du groupe (Figma : « Téléphone / Tableau du groupe »). --}}
@php
    $activeRows = $members->where('membership.active', true);
    $upToDate = $activeRows->filter(fn ($row) => ! $row['balance']->hasDebt())->count();
    $inDebt = $activeRows->count() - $upToDate;
@endphp
<x-layout :title="$group->name">
    @if ($snapshot)
        @include('partials.offline-snapshot')
    @endif
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl md:text-[28px]">{{ $group->name }}</h1>
            <p class="text-encre-doux">
                {{ $group->activeMemberships()->count() }} membres · {{ \App\Support\Fcfa::format($group->amount_fcfa) }} {{ mb_strtolower($group->frequency->label()) }}
            </p>
        </div>
        <span class="pastille pastille-neutre">Mon rôle : {{ $role->label() }}</span>
    </div>

    @if ($subscription && in_array($subscription['state'], ['bientot', 'expire'], true))
        <a href="{{ route('subscription.show', $group) }}" class="mb-5 flex items-center justify-between gap-3 rounded-2xl bg-rouge-clair px-4 py-3 font-medium text-rouge-texte">
            {{ $subscription['state'] === 'expire'
                ? 'Votre abonnement Alodo est terminé.'
                : 'Votre abonnement Alodo se termine dans '.$subscription['daysLeft'].' jour(s).' }}
            <span class="whitespace-nowrap underline">Renouveler</span>
        </a>
    @endif

    @if (session('share_url'))
        <a href="{{ session('share_url') }}" target="_blank" rel="noopener" class="btn btn-whatsapp mb-5 w-full">Prévenir les membres sur WhatsApp</a>
    @endif

    {{-- Carte sombre : le tour en cours, la cagnotte et qui est à jour. --}}
    <section class="mb-5 rounded-2xl bg-encre p-5 text-white">
        @if ($nextTurn)
            <p class="surtitre text-white/60">Tour {{ $nextTurn->position }} sur {{ $turnsCount }}</p>
        @else
            <p class="surtitre text-white/60">Cagnotte d'un tour</p>
        @endif
        <p class="mt-2 font-display text-4xl font-medium">{{ \App\Support\Fcfa::format($potFcfa) }}</p>
        @if ($nextTurn)
            <p class="mt-2 flex items-center gap-2 text-white/80">
                <span class="size-2 shrink-0 rounded-full bg-rouge" aria-hidden="true"></span>
                C'est le tour de {{ $nextTurn->membership->user->name }} · {{ $nextTurn->due_on->translatedFormat('l j F') }}
            </p>
            {{-- QA-16 : la cagnotte aurait déjà dû être versée : on le dit clairement au président. --}}
            @if ($nextTurn->due_on->lt(today()))
                @php($daysLate = (int) $nextTurn->due_on->diffInDays(today()))
                <p class="mt-2 inline-flex rounded-full bg-rouge-clair px-3 py-1 text-sm font-semibold text-rouge-texte">
                    Versement prévu le {{ $nextTurn->due_on->translatedFormat('j F') }}, en retard de {{ $daysLate }} {{ $daysLate > 1 ? 'jours' : 'jour' }}
                </p>
            @endif
        @elseif ($group->type === \App\Enums\GroupType::Rotative)
            <p class="mt-2 text-white/80">L'ordre des tours n'est pas encore tiré.</p>
        @endif

        @if ($canRecord && $nextTurn)
            <a href="{{ route('payouts.create', $group) }}" class="btn btn-clair btn-compact mt-4">Verser la cagnotte <x-arrow /></a>
        @endif

        @if ($canViewMembers && $activeRows->isNotEmpty())
            <div class="mt-5 h-2 overflow-hidden rounded-full bg-white/15" role="progressbar" aria-label="Membres à jour"
                 aria-valuemin="0" aria-valuemax="{{ $activeRows->count() }}" aria-valuenow="{{ $upToDate }}"
                 aria-valuetext="{{ $upToDate }} sur {{ $activeRows->count() }} à jour">
                <div class="h-full rounded-full bg-[#3FA37F]" style="width: {{ round($upToDate / $activeRows->count() * 100) }}%"></div>
            </div>
            <p class="mt-2 text-sm text-white/70">{{ $upToDate }} sur {{ $activeRows->count() }} sont à jour</p>
        @endif
    </section>

    {{-- Membres et soldes (F-15), dans une seule carte comme la maquette. --}}
    @if ($canViewMembers)
        <section class="mb-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl">Membres</h2>
                <div class="flex flex-wrap gap-2">
                    @if ($canRecord)
                        <a href="{{ route('reminders.index', $group) }}" class="btn btn-contour btn-compact">
                            Rappels @if ($inDebt > 0) <span class="ml-1 rounded-full bg-rouge px-2 text-xs text-white">{{ $inDebt }}</span> @endif
                        </a>
                    @endif
                    @can('exportReport', $group)
                        <a href="{{ route('reports.show', $group) }}" class="btn btn-contour btn-compact">Bilan</a>
                    @endcan
                    @if ($canManageTurns && $group->type === \App\Enums\GroupType::Rotative)
                        <a href="{{ route('turns.edit', $group) }}" class="btn btn-contour btn-compact">Tours</a>
                    @endif
                    @if ($canManageMembers)
                        <a href="{{ route('members.create', $group) }}" class="btn btn-sombre btn-compact">+ Membre</a>
                    @endif
                </div>
            </div>

            @if ($members->isEmpty())
                <p class="carte p-4 text-encre-doux">Aucun membre.</p>
            @else
                <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
                    @foreach ($members as $row)
                        @php($m = $row['membership'])
                        <li>
                            <a href="{{ route('members.show', [$group, $m]) }}"
                               class="flex items-center gap-3 px-4 py-3 hover:bg-brume {{ $m->active ? '' : 'opacity-50' }}">
                                <x-avatar :user="$m->user" />
                                <div class="min-w-0 flex-1">
                                    {{-- QA-15 : seul le nom peut être coupé ; le nombre de mains reste toujours lisible. --}}
                                    <p class="flex min-w-0 items-baseline gap-1.5 font-semibold">
                                        <span class="truncate">{{ $m->user->name }}</span>
                                        @if ($m->shares > 1) <span class="shrink-0 text-sm font-normal text-encre-doux">· {{ $m->shares }} mains</span> @endif
                                    </p>
                                    <p class="text-sm text-encre-doux">{{ $row['balance']->summary() }}{{ $m->active ? '' : ' · désactivé' }}</p>
                                </div>
                                <span @class(['pastille', 'pastille-retard' => $row['balance']->hasDebt(), 'pastille-ok' => ! $row['balance']->hasDebt()])>
                                    {{ $row['balance']->isLate() ? 'En retard' : ($row['balance']->catchUp() > 0 ? 'À rattraper' : ($row['balance']->hasDebt() ? 'Pénalité' : 'Payé')) }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @elseif ($myMembership)
        <a href="{{ route('members.show', [$group, $myMembership]) }}" class="carte mb-5 flex items-center justify-between p-4 font-semibold hover:border-encre">
            Voir mon solde et mes paiements <x-arrow />
        </a>
    @endif

    {{-- Action principale du trésorier (NF-15). --}}
    @if ($canRecord)
        <a href="{{ route('contributions.create', $group) }}" class="btn btn-primaire mb-6 w-full">
            Enregistrer une cotisation <x-arrow />
        </a>
    @endif

    @if ($socialFund !== null)
        <a href="{{ route('social-fund.show', $group) }}" class="carte mb-6 flex items-center justify-between gap-3 p-4 hover:border-encre">
            <span>
                <span class="surtitre block text-encre-doux">Caisse sociale</span>
                <span class="font-display text-2xl font-medium">{{ \App\Support\Fcfa::format($socialFund) }}</span>
            </span>
            <x-arrow />
        </a>
    @endif

    <section class="mb-6 carte">
        {{-- QA-15 : sur téléphone, les liens passent sous le titre au lieu de l'écraser sur 3 lignes. --}}
        <div class="mb-3 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
            <h2 class="shrink-0 font-semibold">Règles du groupe</h2>
            <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                @can('viewJournal', $group)
                    <a href="{{ route('audit.index', $group) }}" class="lien">Journal</a>
                @endcan
                @can('manageSubscription', $group)
                    <a href="{{ route('subscription.show', $group) }}" class="lien">Abonnement</a>
                @endcan
                @can('updateRules', $group)
                    <a href="{{ route('rules.edit', $group) }}" class="lien">Modifier</a>
                @endcan
            </div>
        </div>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <dt class="text-encre-doux">Modèle</dt>
            <dd>{{ $group->type->label() }}</dd>
            <dt class="text-encre-doux">Cotisation</dt>
            <dd>{{ \App\Support\Fcfa::format($group->amount_fcfa) }} par main, {{ mb_strtolower($group->frequency->label()) }}</dd>
            <dt class="text-encre-doux">Début</dt>
            <dd>{{ $group->starts_on->translatedFormat('j F Y') }}</dd>
            <dt class="text-encre-doux">Pénalité de retard</dt>
            <dd>{{ \App\Services\Ledger\PenaltyService::describe($group) }}</dd>
            <dt class="text-encre-doux">Caisse sociale</dt>
            <dd>{{ $group->rule('social_fund_enabled') ? 'Oui'.($group->rule('penalties_to_social_fund') ? ', reçoit les pénalités' : '') : 'Non' }}</dd>
        </dl>

        @if ($group->type === \App\Enums\GroupType::Rotative)
            {{-- RM-25, RM-27 : la commission et son historique, visibles par tous les membres. --}}
            <div class="mt-4 border-t border-bordure pt-4 text-sm">
                <div class="mb-1 flex items-center justify-between gap-3">
                    <h3 class="font-sans text-base font-semibold">Commission du responsable</h3>
                    @can('updateCommission', $group)
                        <a href="{{ route('commission.edit', $group) }}" class="lien">Modifier</a>
                    @endcan
                </div>
                <x-commission :group="$group" />
            </div>
        @endif
    </section>

    <section class="carte">
        <h2 class="mb-3 font-semibold">Mutuelle</h2>
        <p class="mb-3">
            @if ($group->mutuelle)
                Ce groupe fait partie de <strong>{{ $group->mutuelle->name }}</strong>.
            @else
                Ce groupe n'est rattaché à aucune Mutuelle.
            @endif
        </p>

        {{-- RM-30 : seul le président, responsable de la Mutuelle, peut changer le rattachement. --}}
        @if ($canChangeMutuelle && $mutuelles->isNotEmpty())
            <form method="POST" action="{{ route('groups.mutuelle.update', $group) }}" class="flex flex-col gap-3 sm:flex-row">
                @csrf
                @method('PUT')
                <label for="mutuelle_id" class="sr-only">Mutuelle</label>
                <select id="mutuelle_id" name="mutuelle_id" class="champ sm:flex-1">
                    <option value="">Aucune Mutuelle</option>
                    @foreach ($mutuelles as $mutuelle)
                        <option value="{{ $mutuelle->id }}" @selected($group->mutuelle_id === $mutuelle->id)>{{ $mutuelle->name }}</option>
                    @endforeach
                </select>
                <x-button>Enregistrer</x-button>
            </form>
        @elseif ($canChangeMutuelle)
            <a href="{{ route('mutuelles.create') }}" class="lien">Créer une Mutuelle</a>
        @endif
    </section>
</x-layout>
