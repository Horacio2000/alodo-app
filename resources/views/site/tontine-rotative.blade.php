{{--
    Page Tontine rotative (Figma : « 6 · Tontine rotative »).
    Le bloc « commission du responsable » vient du document des textes (exemple 12 × 5 000 F = 60 000 F) :
    il n'est pas dans la maquette, on l'a dessiné avec les mêmes éléments (titre de section, cartes).
--}}
@php use App\Support\Site; @endphp
<x-site.layout page="tontine-rotative">

    <section class="site-conteneur grid items-center gap-12 pb-16 pt-10 lg:grid-cols-[1fr_480px] lg:gap-16 lg:pb-24 lg:pt-[72px]">
        <div class="flex flex-col items-start gap-7">
            <div class="flex flex-col gap-[18px]">
                <p class="etiquette text-rouge-texte">Tontine rotative</p>
                <h1 class="titre-xl">Gérez l'ordre des tours, visible par tous.</h1>
                <p class="texte-l text-encre-doux">Qui a cotisé, qui reçoit cette semaine, qui est en retard : Alodo le sait, et tout le monde le voit.</p>
            </div>
            <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:gap-6">
                <a href="{{ route('register') }}" class="btn btn-primaire px-7">Créer ma tontine gratuitement <x-site.fleche /></a>
                <a href="#exemple" class="flex items-center gap-2 font-semibold hover:text-rouge-texte"><x-site.icone nom="play" class="size-5" /> Voir un exemple</a>
            </div>
        </div>
        {{-- Illustration (dessin plat, même style que « Les avantages » de l'accueil). Haut de page : chargée en priorité. --}}
        <figure class="relative min-h-[360px] overflow-hidden rounded-3xl bg-white lg:min-h-[420px]">
            <img src="{{ asset('site/images/rotative-marche-960.webp') }}"
                 srcset="{{ asset('site/images/rotative-marche-480.webp') }} 480w, {{ asset('site/images/rotative-marche-960.webp') }} 960w"
                 sizes="(min-width: 1024px) 480px, 100vw"
                 width="960" height="1200" fetchpriority="high" decoding="async"
                 alt="Illustration : au marché, une vendeuse reçoit son tour de tontine des mains de sa voisine ; sur son téléphone, le versement est validé."
                 class="absolute inset-0 size-full object-cover">
        </figure>
    </section>

    {{-- Le cas d'Afi (personnage d'illustration, pas une cliente) --}}
    <section class="bg-brume">
        <div class="site-conteneur site-section">
            <div class="grid items-center gap-6 rounded-[28px] bg-sable p-6 md:grid-cols-[220px_1fr] lg:gap-10 lg:p-10">
                {{-- Afi est un personnage d'illustration : le dessin le montre clairement (pas de photo d'une vraie personne). --}}
                <img src="{{ asset('site/images/rotative-afi-440.webp') }}"
                     srcset="{{ asset('site/images/rotative-afi-220.webp') }} 220w, {{ asset('site/images/rotative-afi-440.webp') }} 440w"
                     sizes="220px" width="220" height="220" loading="lazy" decoding="async"
                     alt="Illustration : Afi, détendue un dimanche soir, coche les cotisations sur son téléphone ; son cahier et sa calculatrice sont posés de côté."
                     class="mx-auto size-[220px] rounded-3xl object-cover">
                <div class="flex flex-col gap-3.5">
                    <p class="etiquette">Le cas type</p>
                    <h2 class="titre-m">Afi, trésorière d'une tontine de 20 membres</h2>
                    <p>Chacun cotise 5 000 FCFA par semaine. Chaque semaine, un membre reçoit 100 000 FCFA. Avant, Afi passait son dimanche soir sur son cahier. Avec Alodo, elle coche les paiements, et le reçu part tout seul.</p>
                    <p class="text-sm leading-5 text-rouge-texte">Personnage d'illustration : un exemple, pas une cliente.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Fonctionnalités clés --}}
    <section class="site-conteneur site-section flex flex-col gap-10">
        <x-site.titre-section etiquette="Ce qui compte pour une tontine rotative" titre="Tout ce qu'il faut, rien de plus." />
        <div class="grid gap-4 md:grid-cols-2 lg:gap-6">
            @foreach ([
                ['repeat', "L'ordre des tours, fixé et visible", 'Tirage au sort ou ordre choisi : chacun connaît sa date.'],
                ['bell', 'Le montant du tour, calculé', 'Alodo sait combien le bénéficiaire doit recevoir, même avec des retards.'],
                ['wa', 'Les reçus WhatsApp', 'Chaque membre garde la preuve de ses cotisations.'],
                ['calc', 'Les pénalités, appliquées sans discussion', 'La règle est écrite, le calcul est automatique.'],
            ] as [$icon, $title, $text])
                <div class="site-carte bg-brume">
                    <span class="pastille-icone bg-white"><x-site.icone :nom="$icon" class="size-[23px]" /></span>
                    <h3 class="titre-m">{{ $title }}</h3>
                    <p class="text-encre-doux">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Exemple chiffré + calendrier des tours --}}
    <section id="exemple" class="scroll-mt-20 bg-encre text-white">
        <div class="site-conteneur site-section grid items-center gap-12 lg:grid-cols-2">
            <div class="flex flex-col gap-8">
                <x-site.titre-section etiquette="Exemple chiffré" titre="20 membres × 5 000 FCFA par semaine." :clair="true">
                    <p class="texte-l text-white/85">Alodo calcule pour vous la cagnotte, les tours et les retards. <a href="{{ Site::url('tarifs') }}" class="font-semibold underline underline-offset-2">Le prix pour un groupe de 20</a>.</p>
                </x-site.titre-section>
                <dl class="grid grid-cols-3 gap-3">
                    @foreach ([['100 000 F', 'par tour'], ['20', 'tours'], ['20', 'semaines']] as [$value, $label])
                        <div class="rounded-2xl bg-white/7 p-4">
                            <dt class="sr-only">{{ $label }}</dt>
                            <dd class="font-display text-2xl font-semibold leading-9 lg:text-[30px]">{{ $value }}</dd>
                            <dd class="text-sm leading-5 text-white/75">{{ $label }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
            <div class="rounded-[28px] bg-white/5 p-6 lg:p-8" aria-label="Calendrier des tours : tour 6 sur 20">
                <div class="flex items-baseline justify-between">
                    <p class="etiquette">Tour 6 sur 20</p>
                    <p class="text-sm">dimanche : Afi</p>
                </div>
                <ol class="mt-5 grid grid-cols-5 gap-2.5">
                    @for ($i = 1; $i <= 20; $i++)
                        <li @class([
                            'flex aspect-square items-center justify-center rounded-full text-sm font-semibold',
                            'bg-white/90 text-encre' => $i < 6,
                            'bg-rouge text-white' => $i === 6,
                            'border border-white/40 text-white' => $i > 6,
                        ])>{{ $i }}</li>
                    @endfor
                </ol>
                <ul class="mt-5 flex flex-wrap gap-5 text-sm">
                    <li class="flex items-center gap-2"><span class="size-2.5 rounded-full bg-white"></span> Reçu</li>
                    <li class="flex items-center gap-2"><span class="size-2.5 rounded-full bg-rouge"></span> Ce tour</li>
                    <li class="flex items-center gap-2"><span class="size-2.5 rounded-full border border-white"></span> À venir</li>
                </ul>
            </div>
        </div>
    </section>

    {{-- Commission du responsable (texte du document « Textes du site Alodo ») --}}
    <section class="site-conteneur site-section flex flex-col gap-10">
        <x-site.titre-section etiquette="Pour le responsable" titre="Gérez votre commission en toute transparence.">
            <p class="texte-l max-w-[820px] text-encre-doux">Vous organisez, vous relancez, vous portez la responsabilité : il est normal d'être rémunéré. Alodo vous laisse fixer votre commission, et la montre à tout le monde. Pas de soupçon, pas de mauvaise surprise.</p>
        </x-site.titre-section>
        <div class="grid gap-4 lg:grid-cols-2 lg:gap-6">
            <div class="site-carte bg-brume">
                <p class="etiquette text-rouge-texte">Exemple</p>
                <p class="titre-m">12 membres cotisent 5 000 F. La cagnotte du tour fait 60 000 F.</p>
                <ul class="flex flex-col gap-3">
                    @foreach ([['Commission fixe de 2 000 F', '58 000 F'], ['Commission de 5 % (3 000 F)', '57 000 F'], ['Le responsable garde une part (5 000 F)', '55 000 F']] as [$label, $received])
                        <li class="flex items-center justify-between gap-4 rounded-2xl bg-white px-4 py-3">
                            <span>{{ $label }}</span>
                            <span class="shrink-0 text-right text-sm text-encre-doux">le bénéficiaire reçoit<br><strong class="text-base text-encre">{{ $received }}</strong></span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="site-carte border border-bordure bg-white">
                <ul class="flex flex-col gap-4">
                    @foreach ([
                        ["Annoncée avant l'inscription.", 'Chaque membre voit la commission avant de rejoindre le groupe.'],
                        ['Détaillée sur chaque reçu.', 'Cagnotte 60 000 F · commission 3 000 F · reçu 57 000 F.'],
                        ['Fixée par le responsable.', "C'est vous qui décidez du montant. Si vous le changez, chaque membre est prévenu, et le changement reste dans l'historique."],
                        ['Payée par qui vous voulez.', 'Retenue sur la cagnotte du bénéficiaire, ou petit supplément ajouté à chaque cotisation.'],
                    ] as [$strong, $text])
                        <li class="flex gap-2.5"><x-site.icone nom="check" class="mt-0.5 size-5 text-vert" /><span><strong class="font-semibold">{{ $strong }}</strong> {{ $text }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-auto border-t border-bordure pt-4 text-sm leading-5 text-encre-doux">À ne pas confondre : la commission va au responsable. L'abonnement Alodo est payé à part, par le groupe.</p>
            </div>
        </div>
    </section>

    {{-- Questions --}}
    <section class="site-conteneur site-section grid gap-10 pt-0 lg:grid-cols-[1fr_560px] lg:pt-0">
        <x-site.titre-section etiquette="Questions fréquentes" titre="Vos questions sur la tontine rotative.">
            <p class="text-encre-doux"><a href="{{ Site::url('faq') }}" class="lien">Toutes les questions sur Alodo</a>, dont l'ordre des tours.</p>
        </x-site.titre-section>
        <div>
            <x-site.question question="Peut-on échanger deux tours ?" :ouvert="true">Oui, le trésorier le note et tout le monde le voit.</x-site.question>
            <x-site.question question="Et si un membre ne paie pas avant son tour ?">Alodo le signale au trésorier avant le versement.</x-site.question>
            <x-site.question question="Le responsable peut-il prendre une commission ?">Oui, si votre groupe fonctionne ainsi. Elle est affichée avant l'inscription, détaillée sur chaque reçu, et elle va au responsable, pas à Alodo.</x-site.question>
        </div>
    </section>

    <x-site.appel-final bouton="Créer ma tontine gratuitement" />
</x-site.layout>
