{{-- Comptes (F-22) : rechercher, suspendre un compte abusif, le réactiver. --}}
<x-layout title="Comptes · Administration">
    <h1 class="mb-4 text-2xl md:text-[28px]">Administration</h1>
    @include('admin._nav')

    <form method="GET" class="mb-4 flex gap-2">
        <label for="q" class="sr-only">Rechercher un compte</label>
        <input id="q" name="q" value="{{ $search }}" class="champ flex-1" placeholder="Nom ou numéro">
        <button class="btn btn-contour btn-compact">Rechercher</button>
    </form>

    <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
        @forelse ($users as $user)
            <li class="p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-semibold">
                            {{ $user->name }}
                            @if ($user->is_admin) <span class="pastille pastille-neutre ml-1">Admin</span> @endif
                            @if ($user->isSuspended()) <span class="pastille pastille-retard ml-1">Suspendu</span> @endif
                        </p>
                        <p class="text-sm text-encre-doux">
                            {{ $user->displayPhone() }} · {{ $user->memberships_count }} groupe(s) · inscrit le {{ $user->created_at->format('d/m/Y') }}
                            @if ($user->isSuspended()) · motif : {{ $user->suspension_reason }} @endif
                        </p>
                    </div>
                    @if ($user->isSuspended())
                        <form method="POST" action="{{ route('admin.users.reactivate', $user) }}">
                            @csrf
                            <button class="btn btn-contour btn-compact">Réactiver</button>
                        </form>
                    @elseif (! $user->is_admin)
                        <details class="text-sm">
                            <summary class="cursor-pointer lien">Suspendre</summary>
                            <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="mt-2 flex gap-2">
                                @csrf
                                <label for="motif-{{ $user->id }}" class="sr-only">Motif</label>
                                <input id="motif-{{ $user->id }}" name="reason" required minlength="3" class="champ min-h-10 py-1" placeholder="Motif">
                                <button class="btn btn-danger btn-compact">OK</button>
                            </form>
                        </details>
                    @endif
                </div>
            </li>
        @empty
            <li class="p-4 text-encre-doux">Aucun compte.</li>
        @endforelse
    </ul>
    <div class="mt-4">@include('admin._pages', ['paginator' => $users])</div>
</x-layout>
