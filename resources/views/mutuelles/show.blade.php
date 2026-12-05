{{-- Vue du responsable sur SA Mutuelle (la page publique est mutuelles/public). --}}
<x-layout :title="$mutuelle->name">
    @if ($mutuelle->banner_path)
        <img src="{{ $mutuelle->bannerUrl() }}" alt="" class="mb-4 w-full rounded-xl">
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl md:text-[28px]">{{ $mutuelle->name }}</h1>
        <a href="{{ route('mutuelles.edit', $mutuelle) }}" class="btn btn-contour btn-compact">Modifier</a>
    </div>

    {{-- F-26 : partager la page de présentation. --}}
    <section class="mb-6 space-y-3 carte">
        <h2 class="font-semibold">Page à partager</h2>
        <p class="break-all font-mono text-sm">{{ $publicUrl }}</p>
        <div class="flex flex-wrap gap-3">
            <a href="https://wa.me/?text={{ rawurlencode('Découvrez ma Mutuelle « '.$mutuelle->name.' » sur Alodo : '.$publicUrl) }}"
               target="_blank" rel="noopener"
               class="btn btn-whatsapp btn-compact">Envoyer sur WhatsApp</a>
            <a href="{{ $publicUrl }}" target="_blank" class="btn btn-contour btn-compact">Voir la page</a>
        </div>
    </section>

    <section class="mb-6">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-xl">Groupes rattachés</h2>
            <a href="{{ route('groups.create', ['mutuelle' => $mutuelle->id]) }}" class="btn btn-primaire btn-compact">+ Groupe</a>
        </div>
        @forelse ($mutuelle->groups as $group)
            <a href="{{ route('groups.show', $group) }}" class="mb-2 block carte p-4 hover:border-encre">
                <span class="font-semibold">{{ $group->name }}</span>
                <p class="text-sm text-encre-doux">{{ $group->type->label() }}</p>
            </a>
        @empty
            <p class="carte p-4 text-encre-doux">Aucun groupe pour l'instant. Rattachez un groupe existant depuis sa page, ou créez-en un.</p>
        @endforelse
    </section>

    {{-- RM-33 : suppression possible seulement sans groupe rattaché. --}}
    <section class="carte border-rouge-clair">
        <h2 class="mb-2 font-semibold">Supprimer la Mutuelle</h2>
        @if ($mutuelle->groups->isNotEmpty())
            <p class="text-sm text-encre-doux">Détachez d'abord ses groupes pour pouvoir la supprimer. Les groupes eux-mêmes ne sont jamais supprimés.</p>
        @else
            <form method="POST" action="{{ route('mutuelles.destroy', $mutuelle) }}" onsubmit="return confirm('Supprimer cette Mutuelle ?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-compact">Supprimer</button>
            </form>
        @endif
    </section>
</x-layout>
