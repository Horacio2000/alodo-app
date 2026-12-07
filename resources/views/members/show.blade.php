<x-layout :title="$membership->user->name">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <div class="mb-4 flex items-center gap-3">
        <x-avatar :user="$membership->user" />
        <div>
            <h1 class="text-2xl md:text-[28px]">{{ $membership->user->name }}</h1>
            <p class="text-sm text-encre-doux">
                {{ $membership->user->displayPhone() }} · {{ $membership->role->label() }}
                · {{ $membership->shares }} main{{ $membership->shares > 1 ? 's' : '' }}
                {{ $membership->active ? '' : '· désactivé' }}
            </p>
        </div>
    </div>

    @include('members._balance')

    @if ($canRecord && $membership->active)
        <a href="{{ route('contributions.create', [$group, 'membre' => $membership->id]) }}"
           class="btn btn-primaire mb-6 w-full">
            Enregistrer une cotisation <x-arrow />
        </a>
    @endif

    <h2 class="mb-3 text-xl">Historique</h2>
    @error('penalty') <p class="mb-3 rounded-xl bg-rouge-clair p-3 text-sm text-rouge-texte">{{ $message }}</p> @enderror
    <div class="mb-6">
        @include('members._history', ['operations' => $operations, 'group' => $group, 'canRecord' => $canRecord, 'duplicates' => $canRecord ? $duplicates : []])
    </div>

    @if ($canRecord && $membership->active)
        {{-- F-12 : pénalité ajoutée à la main (ex. absence à la réunion), toujours avec un motif. --}}
        <details class="mb-6 carte">
            <summary class="cursor-pointer font-semibold">Ajouter une pénalité</summary>
            <form method="POST" action="{{ route('penalties.store', [$group, $membership]) }}" class="mt-4 space-y-4">
                @csrf
                <x-field name="amount_fcfa" id="penalite_montant" label="Montant (FCFA)" type="number" min="1" step="1" inputmode="numeric"
                         :value="old('amount_fcfa', $group->rule('penalty_fcfa') ?: '')" required />
                <x-field name="note" id="penalite_motif" label="Motif" placeholder="Ex. Absent à la réunion du 5 décembre" required minlength="3" />
                <x-button variant="sombre" loading="Enregistrement…">Ajouter la pénalité</x-button>
            </form>
        </details>
    @endif

    @if ($canManage)
        {{-- Lien personnel : le membre suit son compte sans mot de passe (US-02). --}}
        @if ($membership->active)
            <section class="mb-6 carte">
                <h2 class="mb-2 font-semibold">Lien personnel</h2>
                <p class="mb-3 text-sm text-encre-doux">
                    Chaque envoi crée un nouveau lien : l'ancien ne marche plus.
                    @if ($membership->access_token) Un lien est actif. @else Aucun lien actif. @endif
                </p>
                <div class="flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('members.link.send', [$group, $membership]) }}" target="_blank">
                        @csrf
                        <button class="btn btn-whatsapp btn-compact">Envoyer sur WhatsApp</button>
                    </form>
                    @if ($membership->access_token)
                        <form method="POST" action="{{ route('members.link.revoke', [$group, $membership]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-contour btn-compact">Désactiver le lien</button>
                        </form>
                    @endif
                </div>
            </section>
        @endif

        <section class="mb-6 carte">
            <h2 class="mb-3 font-semibold">Modifier</h2>
            <form method="POST" action="{{ route('members.update', [$group, $membership]) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-field name="shares" label="Nombre de mains" type="number" :value="old('shares', $membership->shares)" min="1" max="10"
                         :hint="$sharesLocked ? 'Les tours sont tirés : les mains ne changent plus pendant ce cycle.' : null"
                         :readonly="$sharesLocked" />
                @if ($canAssignRoles && $membership->role !== \App\Enums\Role::President)
                    <div class="space-y-2">
                        <label for="role" class="etiquette-champ">Rôle</label>
                        <select id="role" name="role" class="champ">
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
                    <button class="btn btn-compact {{ $membership->active ? 'btn-danger' : 'btn-contour' }}">
                        {{ $membership->active ? 'Désactiver ce membre' : 'Réactiver ce membre' }}
                    </button>
                </form>
            @endif
        </section>
    @endif
</x-layout>
