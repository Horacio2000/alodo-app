{{-- Accueil du site vitrine (Figma : « 1 · Accueil », maquettes 390 et 1440 px). --}}
@php use App\Support\Site; @endphp
<x-site.layout page="accueil">

    {{-- Premier écran --}}
    <section class="site-conteneur grid items-center gap-12 pb-16 pt-10 lg:grid-cols-[1fr_560px] lg:gap-16 lg:pb-24 lg:pt-[72px]">
        <div class="flex flex-col items-start gap-7">
            <p class="flex items-center gap-2 rounded-full bg-rouge-clair py-[7px] pl-2.5 pr-3.5 text-sm font-semibold text-rouge-texte">
                <span class="size-2 rounded-full bg-rouge" aria-hidden="true"></span>
                Pour les tontines et les associations du Bénin
            </p>
            <h1 class="titre-xl">Votre tontine, sans cahier ni calculs.</h1>
            <p class="texte-l text-encre-doux">Alodo calcule les cotisations, les tours et les pénalités à votre place. Chaque membre reçoit son reçu sur WhatsApp. Et l'argent reste toujours dans la caisse du groupe.</p>
            <div class="flex flex-col items-start gap-4 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-6">
                <a href="{{ route('register') }}" class="btn btn-primaire sm:whitespace-nowrap px-7">Créer mon groupe gratuitement <x-site.fleche /></a>
                <a href="#comment-ca-marche" class="flex items-center gap-2 whitespace-nowrap font-semibold hover:text-rouge-texte">
                    <x-site.icone nom="play" class="size-[22px]" /> Voir comment ça marche
                </a>
            </div>
            <ul class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-encre-doux">
                @foreach (["Gratuit jusqu'à 15 membres", 'Sans carte bancaire', 'Rien à installer'] as $point)
                    <li class="flex items-center gap-1.5"><x-site.icone nom="check" class="size-[18px] text-vert" /> {{ $point }}</li>
                @endforeach
            </ul>
        </div>

        {{-- Visuel : le téléphone avec le tableau du groupe, sur le motif « Le tour ». Construit en HTML : net sur tous les écrans, et léger. --}}
        <div class="relative mx-auto h-[520px] w-full max-w-[560px] overflow-hidden rounded-[40px] bg-brume lg:h-[600px]" aria-hidden="true">
            <x-site.icone nom="motif-hero" class="absolute left-1/2 top-[30px] size-[460px] -translate-x-1/2 lg:size-[540px]" />
            <div class="absolute left-1/2 top-[40px] w-[270px] -translate-x-1/2 rounded-[44px] bg-encre p-2.5 drop-shadow-[0_30px_30px_rgba(31,38,43,0.25)] lg:top-[50px] lg:w-[300px]">
                <div class="flex flex-col gap-3.5 rounded-[34px] bg-brume px-4 pb-4 pt-[18px]">
                    <div class="flex justify-between text-xs font-semibold"><span>9:41</span><span class="text-[11px] font-normal">3G ▮▮▮</span></div>
                    <div>
                        <p class="font-display text-xl font-medium leading-7 tracking-[-0.2px]">Tontine du marché</p>
                        <p class="text-xs leading-5 text-encre-doux">20 membres · 5 000 F par semaine</p>
                    </div>
                    <div class="flex flex-col gap-2.5 rounded-[20px] bg-encre p-4 text-white">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-semibold uppercase leading-4 tracking-[1.2px] opacity-70">Tour 4 sur 6</span>
                            <x-site.icone nom="le-tour" class="size-[30px]" />
                        </div>
                        <p class="font-display text-[32px] font-semibold leading-9 tracking-[-1px]">100 000 F</p>
                        <p class="flex items-center gap-2 text-[13px] leading-5"><span class="size-2.5 rounded-full bg-rouge"></span> C'est le tour d'Afi · dimanche</p>
                        <div class="h-1.5 overflow-hidden rounded bg-white/15"><div class="h-full w-4/5 rounded bg-vert"></div></div>
                        <p class="text-xs leading-5 opacity-75">16 sur 20 ont cotisé</p>
                    </div>
                    <ul class="rounded-[18px] bg-white px-3.5 py-1 text-[13px] leading-5">
                        @foreach ([['AF', 'Afi Houngbo', true], ['KD', 'Koffi Dossou', true], ['RS', 'Rachida Salami', false], ['MA', 'Marcel Agbo', true]] as [$initials, $name, $paid])
                            <li class="flex items-center gap-2.5 py-2.5">
                                <span class="flex size-8 items-center justify-center rounded-full bg-sable text-[11px] font-semibold">{{ $initials }}</span>
                                <span class="flex-1">{{ $name }}</span>
                                <span @class(['rounded-full px-2 py-[3px] text-[11px] font-semibold', 'bg-vert/12 text-vert' => $paid, 'bg-rouge-clair text-rouge-texte' => ! $paid])>{{ $paid ? 'Payé' : 'En retard' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="absolute left-4 top-[380px] flex items-center gap-2.5 rounded-2xl bg-white py-3 pl-3 pr-4 shadow-[0_10px_30px_rgba(31,38,43,0.12)] lg:left-6 lg:top-[420px]">
                <span class="flex size-8 items-center justify-center rounded-full bg-vert text-white"><x-site.icone nom="check" class="size-4" /></span>
                <span class="flex flex-col leading-5">
                    <span class="text-sm font-semibold">Reçu envoyé sur WhatsApp</span>
                    <span class="text-xs text-encre-doux">Koffi · 5 000 F · tour 4</span>
                </span>
            </div>
        </div>
    </section>

    {{-- Bandeau de confiance --}}
    <section class="site-conteneur pb-16 lg:pb-12">
        <ul class="grid gap-4 rounded-3xl border border-bordure p-5 sm:grid-cols-3 lg:gap-6 lg:p-6">
            @foreach ([['shield', "Alodo ne touche jamais à votre argent"], ['gift', "Gratuit jusqu'à 15 membres"], ['link', 'Rien à installer : un simple lien']] as [$icon, $text])
                <li class="flex items-center gap-3.5">
                    <span class="pastille-icone bg-rouge-clair text-rouge-texte"><x-site.icone :nom="$icon" class="size-[23px]" /></span>
                    <span class="font-semibold">{{ $text }}</span>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Le problème --}}
    <section class="site-conteneur site-section flex flex-col gap-10">
        <x-site.titre-section etiquette="Avant Alodo" titre="Tenir la caisse, c'est un deuxième travail." />
        <div class="grid gap-4 md:grid-cols-3 lg:gap-6">
            @foreach ([
                ['calc', 'Les calculs sans fin', 'Qui a payé, qui est en retard, combien de pénalités… Chaque semaine, vous refaites les additions.'],
                ['alert', 'Les doutes', "« Moi j'ai payé ! » Sans preuve, une simple erreur devient une dispute. Et la confiance s'en va."],
                ['book', 'Le cahier qui disparaît', "Un cahier mouillé, perdu ou parti avec l'ancien trésorier, et c'est l'histoire du groupe qui s'efface."],
            ] as [$icon, $title, $text])
                <div class="site-carte bg-brume">
                    <span class="pastille-icone bg-white"><x-site.icone :nom="$icon" class="size-[23px]" /></span>
                    <h3 class="titre-m">{{ $title }}</h3>
                    <p class="text-encre-doux">{{ $text }}</p>
                </div>
            @endforeach
        </div>
        <p class="texte-l font-semibold">Alodo garde les comptes à votre place. Vous gardez l'esprit d'entraide.</p>
    </section>

    {{-- Comment ça marche --}}
    <section id="comment-ca-marche" class="scroll-mt-20 bg-brume">
        <div class="site-conteneur site-section flex flex-col gap-10">
            <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                <x-site.titre-section etiquette="Comment ça marche" titre="Prêt en 5 minutes. Promis." />
                <x-site.ecouter-fon />
            </div>
            <ol class="grid gap-4 md:grid-cols-3 lg:gap-6">
                @foreach ([
                    ['Créez votre groupe', 'Donnez un nom, le montant, la fréquence et vos règles : pénalités, ordre des tours.'],
                    ['Invitez les membres sur WhatsApp', "Chacun reçoit son lien. Pas d'application à télécharger."],
                    ['Notez les cotisations, Alodo fait le reste', 'Soldes, retards, pénalités et reçus : tout se calcule tout seul.'],
                ] as $i => [$title, $text])
                    <li class="site-carte bg-white">
                        <span @class(['flex size-12 items-center justify-center rounded-full font-display text-2xl font-medium text-white', 'bg-encre' => $i < 2, 'bg-rouge' => $i === 2])>{{ $i + 1 }}</span>
                        <h3 class="titre-m">{{ $title }}</h3>
                        <p class="text-encre-doux">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
            <div class="flex justify-center">
                <a href="{{ route('register') }}" class="btn btn-sombre px-7">Créer mon groupe gratuitement <x-site.fleche /></a>
            </div>
        </div>
    </section>

    {{-- Les avantages : trésorier / membres --}}
    <section class="site-conteneur site-section flex flex-col gap-10">
        <x-site.titre-section etiquette="Les avantages" titre="Un groupe qui tourne bien, c'est un groupe qui dure." />
        <div class="grid gap-4 lg:grid-cols-[420px_1fr] lg:gap-6">
            {{-- Illustration (style dessin plat, aux couleurs d'Alodo) : la trésorière montre le groupe sur son téléphone. --}}
            <figure class="flex min-h-[320px] items-center justify-center overflow-hidden rounded-3xl bg-[#FBE6DF]">
                <img src="{{ asset('site/images/avantages-tresoriere-840.webp') }}"
                     srcset="{{ asset('site/images/avantages-tresoriere-420.webp') }} 420w, {{ asset('site/images/avantages-tresoriere-840.webp') }} 840w"
                     sizes="(min-width: 1024px) 420px, 100vw"
                     width="840" height="840" loading="lazy" decoding="async"
                     alt="Illustration : une trésorière souriante montre sur son téléphone le montant du tour et les cotisations validées ; autour d'elle, un reçu WhatsApp, un calendrier et un cahier barré."
                     class="aspect-square w-full max-w-[560px] object-cover">
            </figure>
            <div class="grid gap-4 lg:gap-6">
                <div class="rounded-3xl bg-encre p-7 text-white lg:p-8">
                    <p class="etiquette">Pour le trésorier et le président</p>
                    <ul class="mt-5 flex flex-col gap-3.5">
                        @foreach ([
                            ['Fini les additions du dimanche soir.', 'Les totaux sont toujours justes, à jour, sans calculatrice.'],
                            ['Fini les contestations.', 'Chaque paiement a son reçu. Les chiffres parlent pour vous.'],
                            ['Moins de relances gênantes.', "Alodo prépare le rappel pour les retardataires. Vous n'avez plus à jouer le gendarme."],
                            ["Un bilan propre pour l'assemblée.", 'Le résumé du cycle en PDF, prêt à partager.'],
                        ] as [$strong, $text])
                            <li class="flex gap-2.5"><x-site.icone nom="check" class="mt-0.5 size-5 text-rouge" /><span><strong class="font-semibold">{{ $strong }}</strong> {{ $text }}</span></li>
                        @endforeach
                    </ul>
                </div>
                <div class="rounded-3xl bg-sable p-7 lg:p-8">
                    <p class="etiquette">Pour chaque membre</p>
                    <ul class="mt-5 flex flex-col gap-3.5">
                        @foreach ([
                            ['Mon solde, quand je veux.', "Ce que j'ai versé, ce qu'il reste, sans demander."],
                            ['Ma date de tour, claire.', "Je sais quand je reçois, je peux m'organiser."],
                            ['Mon reçu sur WhatsApp.', 'La preuve de mon paiement, dans mon téléphone.'],
                            ['Gratuit pour moi.', "C'est le groupe qui choisit l'offre. Les membres ne paient rien à Alodo."],
                        ] as [$strong, $text])
                            <li class="flex gap-2.5"><x-site.icone nom="check" class="mt-0.5 size-5 text-vert" /><span><strong class="font-semibold">{{ $strong }}</strong> {{ $text }}</span></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- Fonctionnalités --}}
    <section id="fonctionnalites" class="site-conteneur site-section flex scroll-mt-20 flex-col gap-10 pt-0 lg:pt-0">
        <x-site.titre-section etiquette="Fonctionnalités" titre="Tout ce qu'il faut. Rien de compliqué." />
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6">
            @foreach ([
                ['Vos règles, pas les nôtres', "Montant, fréquence, pénalités, ordre des tours : Alodo s'adapte à la façon de faire de votre groupe.", false],
                ['Saisie en 2 secondes', 'Un toucher par membre pour noter qui a payé. Ça marche même quand le réseau coupe.', false],
                ['Calculs automatiques', 'Soldes, retards et pénalités calculés tout seuls, sans erreur.', false],
                ['Reçus WhatsApp', 'Chaque membre reçoit la preuve de son paiement.', false],
                ['Rappels aux retardataires', 'Un message prêt à envoyer, poli et clair, par WhatsApp ou SMS.', false],
                ['Espace membre', 'Chacun voit son solde, son historique et sa date de tour.', false],
                ['Historique ineffaçable', 'Chaque modification est enregistrée. Personne ne peut changer un chiffre en douce.', false],
                ['Bilan en PDF', "Le résumé du cycle pour l'assemblée générale.", false],
                ['Paiement Mobile Money', 'MTN MoMo, Moov Money et Celtiis Cash, directement dans la caisse du groupe.', true],
            ] as [$title, $text, $soon])
                <div class="flex h-full flex-col gap-2 rounded-[20px] bg-brume p-6">
                    <h3 class="flex items-center gap-2 font-semibold">
                        {{ $title }}
                        @if ($soon)
                            <span class="rounded-full bg-rouge-clair px-2 py-0.5 text-sm font-semibold text-rouge-texte">Bientôt</span>
                        @endif
                    </h3>
                    <p class="text-encre-doux">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Types de groupes --}}
    <section class="bg-brume">
        <div class="site-conteneur site-section flex flex-col gap-10">
            <x-site.titre-section etiquette="Types de groupes" titre="Votre groupe a sa façon de faire. Alodo la suit." />
            <div class="grid gap-4 md:grid-cols-3 lg:gap-6">
                @foreach ([
                    ['motif-rotative', 'Tontine rotative', "Chacun cotise, un membre reçoit à son tour. Alodo gère l'ordre des tours sans dispute.", Site::url('tontine-rotative')],
                    ['motif-epargne', "Tontine d'épargne", 'Chacun met de côté et retrouve sa part à la fin. Alodo tient le solde de chacun, au franc près.', Site::url('faq')],
                    ['motif-association', 'Association', 'Cotisations, caisse sociale, amendes, plusieurs responsables. Tout le bureau voit la même chose.', Site::url('tarifs')],
                ] as [$motif, $title, $text, $href])
                    <a href="{{ $href }}" class="site-carte group bg-white">
                        <x-site.icone :nom="$motif" class="size-[72px]" />
                        <h3 class="titre-m">{{ $title }}</h3>
                        <p class="text-encre-doux">{{ $text }}</p>
                        <span class="mt-auto flex items-center gap-1.5 pt-2 font-semibold text-rouge-texte group-hover:underline">Découvrir <x-site.icone nom="arrow" class="size-[18px]" /></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Groupes pilotes (aucun faux témoignage : « construit avec des trésoriers ») --}}
    <section class="site-conteneur site-section flex flex-col gap-10">
        <x-site.titre-section etiquette="Groupes pilotes" titre="Construit avec des trésoriers, pas dans un bureau." />
        <div class="flex max-w-[820px] flex-col items-start gap-5 rounded-3xl bg-brume p-7 lg:p-10">
            <p class="texte-l">Alodo est né d'une question simple posée à des trésoriers de tontines au Bénin : « Qu'est-ce qui vous fatigue le plus ? » Leurs réponses ont dessiné chaque écran.</p>
            <p class="texte-l text-encre-doux">En ce moment, Alodo est en test avec <span class="a-remplir">[3]</span> groupes à <span class="a-remplir">[Cotonou / Abomey-Calavi]</span>. Vous voulez faire partie des premiers ?
                @if (Site::founderPlacesLeft() !== null)
                    Il reste {{ Site::founderPlacesLeft() }} places de membre fondateur.
                @endif
            </p>
            <a href="{{ route('register') }}" class="btn btn-contour border-[1.5px] px-7">Réserver ma place <x-site.fleche /></a>
        </div>
    </section>

    {{-- Confiance : l'argent ne passe pas par Alodo --}}
    <section class="bg-encre text-white">
        <div class="site-conteneur site-section grid items-center gap-12 lg:grid-cols-2">
            <div class="flex flex-col items-start gap-6">
                <x-site.titre-section etiquette="Sécurité" titre="Votre argent ne passe jamais par nous." :clair="true">
                    <p class="texte-l text-white/85">Alodo est un cahier, pas une banque. Les membres paient le groupe comme d'habitude : en main propre ou par Mobile Money, sur le compte du groupe. Alodo note, calcule et prouve. Il ne garde jamais un seul franc.</p>
                </x-site.titre-section>
                <ul class="flex flex-col gap-3.5">
                    @foreach ([
                        ['Pas de retrait bloqué, jamais.', 'Nous ne gardons pas votre argent, donc nous ne pouvons pas le bloquer.'],
                        ['Un historique que personne ne peut effacer.', 'Même pas le trésorier.'],
                        ['Vos comptes vous suivent.', "Si le trésorier change, tout l'historique reste au groupe."],
                    ] as [$strong, $text])
                        <li class="flex gap-2.5"><x-site.icone nom="check" class="mt-0.5 size-5 text-rouge" /><span><strong class="font-semibold">{{ $strong }}</strong> <span class="text-white/85">{{ $text }}</span></span></li>
                    @endforeach
                </ul>
                <a href="{{ Site::url('securite') }}" class="flex items-center gap-1.5 font-semibold hover:underline">Tout savoir sur la sécurité <x-site.icone nom="arrow" class="size-[18px]" /></a>
            </div>
            {{-- Schéma : le membre → Mobile Money ou espèces → la caisse du groupe --}}
            <div class="flex flex-col items-center gap-4 rounded-[28px] bg-white/5 p-6 sm:flex-row sm:justify-center lg:p-10">
                @foreach ([['user', 'Le membre', 'bg-white/12'], ['phone', 'Mobile Money ou espèces', 'bg-white/12'], ['wallet', 'La caisse du groupe', 'bg-rouge']] as $i => [$icon, $label, $bg])
                    @if ($i > 0)
                        <x-site.icone nom="arrow" class="size-[22px] rotate-90 text-rouge sm:rotate-0" />
                    @endif
                    <div class="flex w-36 flex-col items-center gap-3 rounded-2xl bg-white/7 p-4 text-center">
                        <span class="flex size-14 items-center justify-center rounded-full {{ $bg }}"><x-site.icone :nom="$icon" class="size-6" /></span>
                        <span class="font-semibold">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Tarifs en résumé --}}
    <section class="site-conteneur site-section flex flex-col gap-10">
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <x-site.titre-section etiquette="Tarifs" titre="Gratuit pour commencer. Pas cher pour grandir." />
            <a href="{{ Site::url('tarifs') }}" class="flex items-center gap-1.5 font-semibold text-rouge-texte hover:underline">Voir tous les tarifs <x-site.icone nom="arrow" class="size-[18px]" /></a>
        </div>
        <div class="grid gap-4 lg:grid-cols-2 lg:gap-6">
            <div class="site-carte bg-brume">
                <p class="etiquette text-encre-doux">Gratuit</p>
                <p class="font-display text-[56px] font-semibold leading-[60px] tracking-[-1.5px]">0 FCFA</p>
                <p class="text-encre-doux">jusqu'à 15 membres, sans limite de temps</p>
                <hr class="border-bordure">
                <p>Au-delà, 2 000 FCFA par mois pour tout le groupe. Les membres ne paient rien.</p>
                <p class="text-sm leading-5 text-encre-doux">Paiement MTN MoMo · Moov Money · Celtiis Cash · sans engagement</p>
            </div>
            <div class="site-carte items-start bg-rouge text-white">
                <div class="flex w-full flex-wrap items-center justify-between gap-2">
                    <p class="etiquette">Membre fondateur</p>
                    <x-site.places-fondateur />
                </div>
                <p class="font-display text-[26px] font-medium leading-[34px] tracking-[-0.3px] lg:text-[28px] lg:leading-9">3 000 FCFA pour 3 mois, puis 1 500 FCFA par mois pendant 1 an, au lieu de 2 000.</p>
                <p>30 places seulement. En plus, votre avis compte : vous nous dites ce qui manque, et nous le construisons.</p>
                <a href="{{ route('register') }}" class="btn btn-clair mt-auto px-7">Réserver ma place <x-site.fleche /></a>
            </div>
        </div>
    </section>

    {{-- FAQ courte --}}
    <section class="site-conteneur site-section grid gap-10 pt-0 lg:grid-cols-[1fr_560px] lg:pt-0">
        <x-site.titre-section etiquette="Questions fréquentes" titre="Vos questions, en bref." />
        <div>
            <x-site.question question="Faut-il installer une application ?" :ouvert="true">Non. Alodo s'ouvre avec un simple lien, depuis n'importe quel smartphone. Vous pouvez l'ajouter à votre écran d'accueil en un toucher.</x-site.question>
            <x-site.question question="Est-ce que les membres doivent payer ?">Non. C'est le groupe qui choisit son offre. Jusqu'à 15 membres, c'est gratuit pour tout le monde.</x-site.question>
            <x-site.question question="Où va l'argent des cotisations ?">Là où il allait avant : dans la caisse ou sur le compte du groupe. Alodo ne touche jamais l'argent.</x-site.question>
            <x-site.question question="Et si un membre n'a pas de smartphone ?">Pas de problème. Le trésorier note sa cotisation pour lui, et il peut recevoir son reçu par SMS.</x-site.question>
            <a href="{{ Site::url('faq') }}" class="mt-6 inline-flex items-center gap-1.5 font-semibold text-rouge-texte hover:underline">Toutes les questions <x-site.icone nom="arrow" class="size-[18px]" /></a>
        </div>
    </section>

    <x-site.appel-final />
</x-site.layout>
