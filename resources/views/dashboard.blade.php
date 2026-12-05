<x-layout title="Tableau de bord">
    <h1 class="mb-6 text-2xl font-bold">Bonjour {{ auth()->user()->name }}</h1>

    <section class="mb-8">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-xl font-semibold">Mes groupes</h2>
            <a href="{{ route('groups.create') }}" class="inline-flex min-h-12 items-center rounded-lg bg-rouge px-4 font-semibold text-white hover:bg-rouge-fonce">+ Groupe</a>
        </div>

        @forelse ($memberships as $membership)
            <a href="{{ route('groups.show', $membership->group) }}" class="mb-2 block rounded-xl bg-white p-4 shadow-sm hover:ring-2 hover:ring-rouge">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-semibold">{{ $membership->group->name }}</span>
                    {{-- RM-18 : le rôle dépend du groupe. --}}
                    <span class="rounded-full bg-sable px-3 py-1 text-sm">{{ $membership->role->label() }}</span>
                </div>
                <p class="text-sm text-gray-600">
                    {{ $membership->group->type->label() }}
                    @if ($membership->group->mutuelle)
                        · {{ $membership->group->mutuelle->name }}
                    @endif
                </p>
            </a>
        @empty
            <p class="rounded-xl bg-white p-4 text-gray-700 shadow-sm">Vous n'avez pas encore de groupe.</p>
        @endforelse
    </section>

    <section>
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-xl font-semibold">Mes Mutuelles</h2>
            <a href="{{ route('mutuelles.create') }}" class="inline-flex min-h-12 items-center rounded-lg border border-encre px-4 font-semibold">+ Mutuelle</a>
        </div>

        @forelse ($mutuelles as $mutuelle)
            <a href="{{ route('mutuelles.show', $mutuelle) }}" class="mb-2 block rounded-xl bg-white p-4 shadow-sm hover:ring-2 hover:ring-rouge">
                <span class="font-semibold">{{ $mutuelle->name }}</span>
                <p class="text-sm text-gray-600">{{ trans_choice('{0} Aucun groupe|{1} 1 groupe|[2,*] :count groupes', $mutuelle->groups_count) }}</p>
            </a>
        @empty
            <p class="rounded-xl bg-white p-4 text-gray-700 shadow-sm">
                Une Mutuelle regroupe vos tontines sous un même nom, avec votre photo et votre règlement.
                Elle rassure les nouveaux membres.
            </p>
        @endforelse
    </section>
</x-layout>
