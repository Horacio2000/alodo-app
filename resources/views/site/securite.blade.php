{{-- Page Sécurité (Figma : « 3 · Sécurité »). --}}
@php use App\Support\Site; @endphp
<x-site.layout page="securite">

    <section class="bg-encre text-white">
        <div class="site-conteneur grid items-center gap-12 py-16 lg:grid-cols-[1fr_500px] lg:gap-20 lg:py-24">
            <div class="flex flex-col items-start gap-7">
                <div class="flex flex-col gap-[18px]">
                    <p class="etiquette text-white/60">Sécurité et confiance</p>
                    <h1 class="titre-xl">Votre argent reste à votre groupe. Toujours.</h1>
                    <p class="texte-l text-white/75">Alodo tient les comptes. Il ne tient jamais la caisse.</p>
                </div>
                <a href="{{ route('register') }}" class="btn btn-primaire px-7">Créer mon groupe en confiance <x-site.fleche /></a>
            </div>

            {{-- Schéma : le chemin de l'argent --}}
            <div class="flex flex-col gap-2.5 rounded-[28px] bg-white/5 p-6 lg:p-8">
                @foreach ([['user', 'Le membre', 'paie sa cotisation', 'bg-white/12'], ['phone', 'Mobile Money ou espèces', 'directement au groupe', 'bg-white/12'], ['wallet', 'La caisse du groupe', 'gérée par vos responsables', 'bg-rouge']] as $i => [$icon, $title, $text, $bg])
                    @if ($i > 0)
                        <x-site.icone nom="down" class="mx-auto size-5 text-rouge" />
                    @endif
                    <div class="flex items-center gap-3.5 rounded-2xl bg-white/7 px-4 py-3.5">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full {{ $bg }}"><x-site.icone :nom="$icon" class="size-[22px]" /></span>
                        <span class="flex flex-col"><span class="font-semibold">{{ $title }}</span><span class="text-sm leading-5 text-white/65">{{ $text }}</span></span>
                    </div>
                @endforeach
                <p class="flex gap-3 rounded-2xl border border-dashed border-white/25 px-4 py-3.5 text-sm leading-5 text-white/85">
                    <x-site.icone nom="note" class="size-5" />
                    <span>Beaucoup d'applications gardent l'argent des cotisations sur leur propre compte. Le jour où elles bloquent les retraits, le groupe ne peut rien faire. Alodo fonctionne autrement : l'argent va du membre au groupe, directement. Nous, nous notons et nous calculons.</span>
                </p>
            </div>
        </div>
    </section>

    {{-- Qui voit quoi --}}
    <section class="site-conteneur site-section flex flex-col gap-10">
        <x-site.titre-section etiquette="Rôles" titre="Chacun voit ce qu'il doit voir.">
            <p class="texte-l max-w-[720px] text-encre-doux">Le trésorier enregistre, le président contrôle, chaque membre suit son propre compte.</p>
        </x-site.titre-section>
        <div class="grid gap-4 md:grid-cols-3 lg:gap-6">
            @foreach ([
                ['bg-rouge', 'Trésorier', ['Note les cotisations', 'Voit tout le groupe']],
                ['bg-encre', 'Président', ['Voit tout le groupe', 'Voit le bilan du cycle']],
                ['bg-vert', 'Membre', ['Voit son solde', 'Voit sa date de tour', 'Voit son historique']],
            ] as [$dot, $role, $rights])
                <div class="site-carte border border-bordure bg-white">
                    <h3 class="titre-m flex items-center gap-3"><span class="size-3.5 rounded-full {{ $dot }}" aria-hidden="true"></span>{{ $role }}</h3>
                    <ul class="flex flex-col gap-3 pt-1.5">
                        @foreach ($rights as $right)
                            <li class="flex gap-2.5"><x-site.icone nom="check" class="mt-0.5 size-5 text-vert" /> {{ $right }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Comment Alodo protège le groupe (des faits vérifiables dans l'application, pas des promesses) --}}
    <section class="bg-brume">
        <div class="site-conteneur site-section flex flex-col gap-10">
            <x-site.titre-section etiquette="Protection" titre="Comment Alodo protège votre groupe." />
            <div class="grid gap-4 md:grid-cols-2 lg:gap-6">
                <div class="site-carte bg-white">
                    <span class="pastille-icone bg-rouge-clair text-rouge-texte"><x-site.icone nom="history" class="size-[23px]" /></span>
                    <h3 class="titre-m">Un historique que personne ne peut effacer</h3>
                    <p class="text-encre-doux">Chaque modification garde une trace : qui, quoi, quand. Une erreur se corrige, mais elle ne disparaît pas en douce.</p>
                </div>
                <div class="site-carte bg-white">
                    <span class="pastille-icone bg-rouge-clair text-rouge-texte"><x-site.icone nom="file" class="size-[23px]" /></span>
                    <h3 class="titre-m">Vos comptes ne partent pas avec le trésorier</h3>
                    <p class="text-encre-doux">Tout est sauvegardé en ligne. Si le trésorier change, le nouveau reprend l'historique complet. Le bilan PDF se télécharge à tout moment.</p>
                </div>
                <div class="site-carte bg-white">
                    <span class="pastille-icone bg-rouge-clair text-rouge-texte"><x-site.icone nom="shield" class="size-[23px]" /></span>
                    <h3 class="titre-m">Vos données sont protégées</h3>
                    <p class="text-encre-doux">Connexion sécurisée. Données personnelles traitées selon les règles de l'APDP au Bénin. Nous ne vendons jamais vos données. Déclaration auprès de l'APDP : <span class="en-cours">en cours</span>.</p>
                </div>
                <div class="site-carte bg-white">
                    <span class="pastille-icone bg-rouge-clair text-rouge-texte"><x-site.icone nom="lock" class="size-[23px]" /></span>
                    <h3 class="titre-m">Un cadre clair</h3>
                    <p class="text-encre-doux">Alodo sert aux tontines et associations entre personnes qui se connaissent. Nous n'acceptons pas les tontiniers, les collecteurs ni l'Adogbè.</p>
                </div>
            </div>
            {{-- Maillage interne (docs/seo.md) : des ancres qui disent où mène le lien. --}}
            <p class="text-encre-doux">Pour aller plus loin : <a href="{{ Site::url('confidentialite') }}" class="lien">comment nous protégeons vos données</a>, <a href="{{ Site::url('faq') }}" class="lien">vos questions sur l'argent du groupe</a> et <a href="{{ Site::url('tarifs') }}" class="lien">le prix pour votre groupe</a>.</p>
        </div>
    </section>

    <x-site.appel-final bouton="Créer mon groupe en confiance" />
</x-site.layout>
