{{--
    Lot 13 : « Premiers pas ». Conseille de créer sa Mutuelle avant ses groupes, sans l'imposer (RM-30).
    $firstSteps vaut "debut", "mutuelle_vide" ou "conseil_mutuelle" (voir DashboardController::firstSteps).
--}}
@if ($firstSteps === 'debut')
    <section class="carte mb-8" aria-labelledby="premiers-pas">
        <h2 id="premiers-pas" class="mb-1 text-xl">Premiers pas</h2>
        <p class="mb-5 text-encre-doux">Deux étapes pour lancer votre tontine sur Alodo.</p>

        <ol class="space-y-5">
            <li class="flex gap-4">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-rouge font-semibold text-white">1</span>
                <div class="space-y-3">
                    <div>
                        <p class="font-semibold">Créez votre Mutuelle</p>
                        <p class="text-sm text-encre-doux">Le nom, la photo et le règlement que verront vos membres. Elle rassemble toutes vos tontines et rassure les nouveaux venus.</p>
                    </div>
                    <a href="{{ route('mutuelles.create') }}" class="btn btn-primaire btn-compact">Créer ma Mutuelle</a>
                </div>
            </li>
            <li class="flex gap-4">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brume font-semibold text-encre-doux">2</span>
                <div>
                    <p class="font-semibold">Créez votre premier groupe</p>
                    <p class="text-sm text-encre-doux">Vous y ajoutez vos membres et le montant des cotisations.</p>
                    <a href="{{ route('groups.create') }}" class="lien mt-1 inline-block text-sm">Une seule tontine ? Passer directement à cette étape</a>
                </div>
            </li>
        </ol>
    </section>
@elseif ($firstSteps === 'mutuelle_vide')
    @php($mutuelle = $mutuelles->first())
    <section class="carte mb-8 flex flex-wrap items-center justify-between gap-4" aria-labelledby="premiers-pas">
        <div class="flex gap-4">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-vert font-semibold text-white" aria-hidden="true">✓</span>
            <div>
                <h2 id="premiers-pas" class="font-semibold">Votre Mutuelle {{ $mutuelle->name }} est prête</h2>
                <p class="text-sm text-encre-doux">Dernière étape : créez votre premier groupe dans cette Mutuelle.</p>
            </div>
        </div>
        <a href="{{ route('groups.create', ['mutuelle' => $mutuelle->id]) }}" class="btn btn-primaire btn-compact">Créer un groupe</a>
    </section>
@elseif ($firstSteps === 'conseil_mutuelle')
    <section class="mb-8 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-bordure bg-white px-5 py-4" aria-label="Conseil">
        <p class="text-sm">
            <strong>Rassemblez vos groupes sous une Mutuelle :</strong>
            vos nouveaux membres verront votre nom, votre photo et votre règlement.
        </p>
        <div class="flex items-center gap-3">
            <a href="{{ route('mutuelles.create') }}" class="btn btn-contour btn-compact">Créer ma Mutuelle</a>
            <form method="POST" action="{{ route('dashboard.mutuelle-hint.dismiss') }}">
                @csrf
                <button type="submit" class="min-h-12 text-sm text-encre-doux underline">Plus tard</button>
            </form>
        </div>
    </section>
@endif
