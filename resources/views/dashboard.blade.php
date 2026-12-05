<x-layout title="Tableau de bord">
    <h1 class="mb-6 text-2xl md:text-[28px]">Bonjour {{ auth()->user()->name }}</h1>

    @if ($stats)
        @include('dashboard._stats')
    @endif

    <section class="mb-8">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-xl">Mes groupes</h2>
            <a href="{{ route('groups.create') }}" class="btn btn-primaire btn-compact">+ Groupe</a>
        </div>

        @forelse ($memberships as $membership)
            <a href="{{ route('groups.show', $membership->group) }}" class="mb-2 block carte p-4 hover:border-encre">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-semibold">{{ $membership->group->name }}</span>
                    {{-- RM-18 : le rôle dépend du groupe. --}}
                    <span class="pastille pastille-neutre">{{ $membership->role->label() }}</span>
                </div>
                <p class="text-sm text-encre-doux">
                    {{ $membership->group->type->label() }}
                    @if ($membership->group->mutuelle)
                        · {{ $membership->group->mutuelle->name }}
                    @endif
                </p>
            </a>
        @empty
            <p class="carte p-4 text-encre-doux">Vous n'avez pas encore de groupe.</p>
        @endforelse
    </section>

    <section>
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-xl">Mes Mutuelles</h2>
            <a href="{{ route('mutuelles.create') }}" class="btn btn-contour btn-compact">+ Mutuelle</a>
        </div>

        @forelse ($mutuelles as $mutuelle)
            <a href="{{ route('mutuelles.show', $mutuelle) }}" class="mb-2 block carte p-4 hover:border-encre">
                <span class="font-semibold">{{ $mutuelle->name }}</span>
                <p class="text-sm text-encre-doux">{{ trans_choice('{0} Aucun groupe|{1} 1 groupe|[2,*] :count groupes', $mutuelle->groups_count) }}</p>
            </a>
        @empty
            <p class="carte p-4 text-encre-doux">
                Une Mutuelle regroupe vos tontines sous un même nom, avec votre photo et votre règlement.
                Elle rassure les nouveaux membres.
            </p>
        @endforelse
    </section>
</x-layout>
