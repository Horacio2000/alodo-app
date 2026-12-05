<x-layout :title="$group->name">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">{{ $group->name }}</h1>
        <span class="rounded-full bg-white px-3 py-1 text-sm shadow-sm">Mon rôle : {{ $role->label() }}</span>
    </div>

    <section class="mb-6 rounded-xl bg-white p-5 shadow-sm">
        <h2 class="mb-3 font-semibold">Règles du groupe</h2>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <dt class="text-gray-600">Modèle</dt>
            <dd>{{ $group->type->label() }}</dd>
            <dt class="text-gray-600">Cotisation</dt>
            <dd>{{ \App\Support\Fcfa::format($group->amount_fcfa) }}, {{ mb_strtolower($group->frequency->label()) }}</dd>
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
