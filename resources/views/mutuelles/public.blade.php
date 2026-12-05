{{--
    Page publique d'une Mutuelle (RM-32), vue par une personne invitée.
    INTERDIT ici : soldes, montants collectés, noms de membres.
    Autorisé : présentation, responsable, règlement, et les RÈGLES des groupes (dont la commission, RM-25).
--}}
<x-layout :title="$mutuelle->name">
    <x-slot:head>
        <meta name="description" content="{{ Str::limit($mutuelle->description, 150) }}">
        <meta property="og:title" content="{{ $mutuelle->name }}">
        @if ($mutuelle->banner_path)
            <meta property="og:image" content="{{ $mutuelle->bannerUrl() }}">
        @endif
    </x-slot:head>

    @if ($mutuelle->banner_path)
        <img src="{{ $mutuelle->bannerUrl() }}" alt="" class="mb-4 w-full rounded-xl">
    @endif

    <h1 class="mb-3 text-2xl font-bold">{{ $mutuelle->name }}</h1>

    <div class="mb-6 flex items-center gap-3">
        <x-avatar :user="$owner" />
        <div>
            <p class="font-semibold">{{ $owner->name }}</p>
            <p class="text-sm text-gray-600">Responsable</p>
        </div>
    </div>

    @if ($mutuelle->description)
        <p class="mb-6 whitespace-pre-line">{{ $mutuelle->description }}</p>
    @endif

    <section class="mb-6">
        <h2 class="mb-3 text-xl font-semibold">Groupes</h2>
        @forelse ($groups as $group)
            <article class="mb-3 rounded-xl bg-white p-4 shadow-sm">
                <h3 class="font-semibold">{{ $group->name }}</h3>
                <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                    <dt class="text-gray-600">Type</dt>
                    <dd>{{ $group->type->label() }}</dd>
                    <dt class="text-gray-600">Cotisation</dt>
                    <dd>{{ \App\Support\Fcfa::format($group->amount_fcfa) }}, {{ mb_strtolower($group->frequency->label()) }}</dd>
                    <dt class="text-gray-600">Début</dt>
                    <dd>{{ $group->starts_on->translatedFormat('j F Y') }}</dd>
                    <dt class="text-gray-600">Pénalité de retard</dt>
                    <dd>
                        @if ($group->rule('penalty_fcfa', 0) > 0)
                            {{ \App\Support\Fcfa::format($group->rule('penalty_fcfa')) }} après {{ $group->rule('grace_days') }} jour(s)
                        @else
                            Aucune
                        @endif
                    </dd>
                    <dt class="text-gray-600">Commission du responsable</dt>
                    <dd>{{ $group->rule('commission.enabled') ? 'Oui, détaillée dans les règles du groupe' : 'Aucune' }}</dd>
                </dl>
            </article>
        @empty
            <p class="rounded-xl bg-white p-4 text-gray-700 shadow-sm">Aucun groupe pour le moment.</p>
        @endforelse
    </section>

    @if ($mutuelle->hasRules())
        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-xl font-semibold">Règlement</h2>
            @if ($mutuelle->rules_text)
                <div class="mb-4 whitespace-pre-line text-sm">{{ $mutuelle->rules_text }}</div>
            @endif
            @if ($mutuelle->rules_pdf_path)
                <a href="{{ route('mutuelles.public.rules', $mutuelle->slug) }}" class="inline-flex min-h-12 items-center rounded-lg border border-encre px-4 font-semibold">
                    Télécharger le règlement (PDF)
                </a>
            @endif
        </section>
    @endif
</x-layout>
