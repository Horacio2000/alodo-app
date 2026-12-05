<x-layout :title="$membership->user->name">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="underline">{{ $group->name }}</a></p>
    <div class="mb-4 flex items-center gap-3">
        <x-avatar :user="$membership->user" />
        <div>
            <h1 class="text-2xl font-bold">{{ $membership->user->name }}</h1>
            <p class="text-sm text-gray-600">
                {{ $membership->user->displayPhone() }} · {{ $membership->role->label() }}
                · {{ $membership->shares }} main{{ $membership->shares > 1 ? 's' : '' }}
                {{ $membership->active ? '' : '· désactivé' }}
            </p>
        </div>
    </div>

    @include('members._balance')

    @if ($canRecord && $membership->active)
        <a href="{{ route('contributions.create', [$group, 'membre' => $membership->id]) }}"
           class="mb-6 flex min-h-14 w-full items-center justify-center rounded-xl bg-rouge text-lg font-semibold text-white hover:bg-rouge-fonce">
            Encaisser une cotisation
        </a>
    @endif

    <h2 class="mb-3 text-xl font-semibold">Historique</h2>
    <div class="mb-6">
        @include('members._history', ['operations' => $operations, 'group' => $group, 'canRecord' => $canRecord])
    </div>

    @if ($canManage)
        {{-- Lien personnel : le membre suit son compte sans mot de passe (US-02). --}}
        @if ($membership->active)
            <section class="mb-6 rounded-xl bg-white p-5 shadow-sm">
                <h2 class="mb-2 font-semibold">Lien personnel</h2>
                <p class="mb-3 text-sm text-gray-700">
                    Chaque envoi crée un nouveau lien : l'ancien ne marche plus.
                    @if ($membership->access_token) Un lien est actif. @else Aucun lien actif. @endif
                </p>
                <div class="flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('members.link.send', [$group, $membership]) }}" target="_blank">
                        @csrf
                        <button class="min-h-12 rounded-lg bg-[#25D366] px-4 font-semibold text-white">Envoyer sur WhatsApp</button>
                    </form>
                    @if ($membership->access_token)
                        <form method="POST" action="{{ route('members.link.revoke', [$group, $membership]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="min-h-12 rounded-lg border border-encre px-4 font-semibold">Désactiver le lien</button>
                        </form>
                    @endif
                </div>
            </section>
        @endif

        <section class="mb-6 rounded-xl bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-semibold">Modifier</h2>
            <form method="POST" action="{{ route('members.update', [$group, $membership]) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-field name="shares" label="Nombre de mains" type="number" :value="old('shares', $membership->shares)" min="1" max="10"
                         :hint="$sharesLocked ? 'Les tours sont tirés : les mains ne changent plus pendant ce cycle.' : null"
                         :readonly="$sharesLocked" />
                @if ($canAssignRoles && $membership->role !== \App\Enums\Role::President)
                    <div class="space-y-1">
                        <label for="role" class="block font-medium">Rôle</label>
                        <select id="role" name="role" class="block min-h-12 w-full rounded-lg border border-gray-300 bg-white px-3">
                            @foreach ([\App\Enums\Role::Membre, \App\Enums\Role::Tresorier] as $r)
                                <option value="{{ $r->value }}" @selected($membership->role === $r)>{{ $r->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <x-button>Enregistrer</x-button>
            </form>

            @if ($membership->role !== \App\Enums\Role::President)
                <form method="POST" action="{{ route('members.toggle', [$group, $membership]) }}" class="mt-4">
                    @csrf
                    @method('PATCH')
                    <button class="min-h-12 rounded-lg border px-4 font-semibold {{ $membership->active ? 'border-red-700 text-red-700' : 'border-encre' }}">
                        {{ $membership->active ? 'Désactiver ce membre' : 'Réactiver ce membre' }}
                    </button>
                </form>
            @endif
        </section>
    @endif
</x-layout>
