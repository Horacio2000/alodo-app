<x-layout :title="$group->name">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">{{ $group->name }}</h1>
        <span class="rounded-full bg-white px-3 py-1 text-sm shadow-sm">Mon rôle : {{ $role->label() }}</span>
    </div>

    {{-- Action principale du trésorier, en haut et bien visible (NF-15). --}}
    @if ($canRecord)
        <a href="{{ route('contributions.create', $group) }}"
           class="mb-6 flex min-h-14 w-full items-center justify-center rounded-xl bg-rouge text-lg font-semibold text-white hover:bg-rouge-fonce">
            Encaisser une cotisation
        </a>
    @endif

    @if ($nextTurn)
        <section class="mb-6 rounded-xl bg-encre p-5 text-white">
            <p class="text-sm opacity-80">Prochain tour</p>
            <p class="text-lg font-semibold">{{ $nextTurn->membership->user->name }} · {{ $nextTurn->due_on->translatedFormat('j F Y') }}</p>
        </section>
    @endif

    {{-- Membres et soldes (F-15). --}}
    @if ($canViewMembers)
        <section class="mb-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold">Membres ({{ $members->where('membership.active', true)->count() }})</h2>
                <div class="flex gap-2">
                    @if ($canManageTurns && $group->type === \App\Enums\GroupType::Rotative)
                        <a href="{{ route('turns.edit', $group) }}" class="inline-flex min-h-12 items-center rounded-lg border border-encre px-4 font-semibold">Tours</a>
                    @endif
                    @if ($canManageMembers)
                        <a href="{{ route('members.create', $group) }}" class="inline-flex min-h-12 items-center rounded-lg bg-rouge px-4 font-semibold text-white hover:bg-rouge-fonce">+ Membre</a>
                    @endif
                </div>
            </div>

            @forelse ($members as $row)
                @php($m = $row['membership'])
                <a href="{{ route('members.show', [$group, $m]) }}"
                   class="mb-2 flex items-center justify-between gap-3 rounded-xl bg-white p-4 shadow-sm hover:ring-2 hover:ring-rouge {{ $m->active ? '' : 'opacity-50' }}">
                    <div>
                        <p class="font-semibold">
                            {{ $m->user->name }}
                            @if ($m->shares > 1) <span class="text-sm font-normal text-gray-600">· {{ $m->shares }} mains</span> @endif
                        </p>
                        <p class="text-sm text-gray-600">{{ $m->role->label() }}{{ $m->active ? '' : ' · désactivé' }}</p>
                    </div>
                    <span @class([
                        'rounded-full px-3 py-1 text-sm font-medium',
                        'bg-red-100 text-red-800' => $row['balance']->isLate(),
                        'bg-green-100 text-green-800' => ! $row['balance']->isLate(),
                    ])>{{ $row['balance']->summary() }}</span>
                </a>
            @empty
                <p class="rounded-xl bg-white p-4 text-gray-700 shadow-sm">Aucun membre.</p>
            @endforelse
        </section>
    @elseif ($myMembership)
        <a href="{{ route('members.show', [$group, $myMembership]) }}" class="mb-6 block rounded-xl bg-white p-4 font-semibold shadow-sm">Voir mon solde et mes paiements</a>
    @endif

    <section class="mb-6 rounded-xl bg-white p-5 shadow-sm">
        <h2 class="mb-3 font-semibold">Règles du groupe</h2>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <dt class="text-gray-600">Modèle</dt>
            <dd>{{ $group->type->label() }}</dd>
            <dt class="text-gray-600">Cotisation</dt>
            <dd>{{ \App\Support\Fcfa::format($group->amount_fcfa) }} par main, {{ mb_strtolower($group->frequency->label()) }}</dd>
            <dt class="text-gray-600">Début</dt>
            <dd>{{ $group->starts_on->translatedFormat('j F Y') }}</dd>
            <dt class="text-gray-600">Pénalité de retard</dt>
            <dd>{{ $group->rule('penalty_fcfa', 0) > 0 ? \App\Support\Fcfa::format($group->rule('penalty_fcfa')).' après '.$group->rule('grace_days').' jour(s)' : 'Aucune' }}</dd>
            <dt class="text-gray-600">Caisse sociale</dt>
            <dd>{{ $group->rule('social_fund_enabled') ? 'Oui' : 'Non' }}</dd>
            <dt class="text-gray-600">Commission</dt>
            <dd>{{ $group->rule('commission.enabled') ? 'Oui' : 'Aucune' }}</dd>
        </dl>
    </section>

    <section class="rounded-xl bg-white p-5 shadow-sm">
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
                <select id="mutuelle_id" name="mutuelle_id" class="min-h-12 flex-1 rounded-lg border border-gray-300 bg-white px-3">
                    <option value="">Aucune Mutuelle</option>
                    @foreach ($mutuelles as $mutuelle)
                        <option value="{{ $mutuelle->id }}" @selected($group->mutuelle_id === $mutuelle->id)>{{ $mutuelle->name }}</option>
                    @endforeach
                </select>
                <x-button>Enregistrer</x-button>
            </form>
        @elseif ($canChangeMutuelle)
            <a href="{{ route('mutuelles.create') }}" class="font-semibold text-rouge underline">Créer une Mutuelle</a>
        @endif
    </section>
</x-layout>
