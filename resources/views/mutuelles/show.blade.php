{{-- Vue du responsable sur SA Mutuelle (la page publique est mutuelles/public). --}}
<x-layout :title="$mutuelle->name">
    @if ($mutuelle->banner_path)
        <img src="{{ $mutuelle->bannerUrl() }}" alt="" class="mb-4 w-full rounded-xl">
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">{{ $mutuelle->name }}</h1>
        <a href="{{ route('mutuelles.edit', $mutuelle) }}" class="inline-flex min-h-12 items-center rounded-lg border border-encre px-4 font-semibold">Modifier</a>
    </div>

    {{-- F-26 : partager la page de présentation. --}}
    <section class="mb-6 space-y-3 rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Page à partager</h2>
        <p class="break-all font-mono text-sm">{{ $publicUrl }}</p>
        <div class="flex flex-wrap gap-3">
            <a href="https://wa.me/?text={{ rawurlencode('Découvrez ma Mutuelle « '.$mutuelle->name.' » sur Alodo : '.$publicUrl) }}"
               target="_blank" rel="noopener"
               class="inline-flex min-h-12 items-center rounded-lg bg-[#25D366] px-4 font-semibold text-white">Envoyer sur WhatsApp</a>
            <a href="{{ $publicUrl }}" target="_blank" class="inline-flex min-h-12 items-center rounded-lg border border-encre px-4 font-semibold">Voir la page</a>
        </div>
    </section>

    <section class="mb-6">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-xl font-semibold">Groupes rattachés</h2>
            <a href="{{ route('groups.create', ['mutuelle' => $mutuelle->id]) }}" class="inline-flex min-h-12 items-center rounded-lg bg-rouge px-4 font-semibold text-white hover:bg-rouge-fonce">+ Groupe</a>
        </div>
        @forelse ($mutuelle->groups as $group)
            <a href="{{ route('groups.show', $group) }}" class="mb-2 block rounded-xl bg-white p-4 shadow-sm hover:ring-2 hover:ring-rouge">
                <span class="font-semibold">{{ $group->name }}</span>
                <p class="text-sm text-gray-600">{{ $group->type->label() }}</p>
            </a>
        @empty
            <p class="rounded-xl bg-white p-4 text-gray-700 shadow-sm">Aucun groupe pour l'instant. Rattachez un groupe existant depuis sa page, ou créez-en un.</p>
        @endforelse
    </section>

    {{-- RM-33 : suppression possible seulement sans groupe rattaché. --}}
    <section class="rounded-xl border border-red-200 bg-white p-5">
        <h2 class="mb-2 font-semibold">Supprimer la Mutuelle</h2>
        @if ($mutuelle->groups->isNotEmpty())
            <p class="text-sm text-gray-700">Détachez d'abord ses groupes pour pouvoir la supprimer. Les groupes eux-mêmes ne sont jamais supprimés.</p>
        @else
            <form method="POST" action="{{ route('mutuelles.destroy', $mutuelle) }}" onsubmit="return confirm('Supprimer cette Mutuelle ?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="min-h-12 rounded-lg border border-red-700 px-4 font-semibold text-red-700">Supprimer</button>
            </form>
        @endif
    </section>
</x-layout>
