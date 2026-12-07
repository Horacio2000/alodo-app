{{-- Liste des groupes (F-22) : nom, président, membres, abonnement. Pas de montants. --}}
<x-layout title="Groupes · Administration">
    <h1 class="mb-4 text-2xl md:text-[28px]">Administration</h1>
    @include('admin._nav')

    <form method="GET" class="mb-4 flex gap-2">
        <label for="q" class="sr-only">Rechercher un groupe</label>
        <input id="q" name="q" value="{{ $search }}" class="champ flex-1" placeholder="Nom du groupe">
        <button class="btn btn-contour btn-compact">Rechercher</button>
    </form>

    <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
        @forelse ($groups as $group)
            @php($president = $group->memberships->first()?->user)
            @php($paidUntil = $group->paid_until ? \Carbon\Carbon::parse($group->paid_until) : null)
            <li class="flex flex-wrap items-center justify-between gap-2 p-4">
                <div>
                    <p class="font-semibold"><a href="{{ route('admin.groups.show', $group) }}" class="lien">{{ $group->name }}</a></p>
                    <p class="text-sm text-encre-doux">
                        {{ $group->type->label() }} · {{ $group->active_members_count }} membres
                        · président(e) : {{ $president?->name ?? '—' }} {{ $president ? '('.$president->displayPhone().')' : '' }}
                        · créé le {{ $group->created_at->format('d/m/Y') }}
                    </p>
                </div>
                <span @class(['pastille', 'pastille-ok' => $paidUntil?->gte(today()), 'pastille-neutre' => ! $paidUntil?->gte(today())])>
                    {{ $paidUntil?->gte(today()) ? 'Abonné jusqu\'au '.$paidUntil->format('d/m/Y') : ($paidUntil ? 'Abonnement expiré' : 'Gratuit') }}
                </span>
            </li>
        @empty
            <li class="p-4 text-encre-doux">Aucun groupe.</li>
        @endforelse
    </ul>
    <div class="mt-4">@include('admin._pages', ['paginator' => $groups])</div>
</x-layout>
