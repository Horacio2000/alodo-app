{{--
    Page FAQ (Figma : « 4 · FAQ »). Recherche et filtres par thème : resources/js/site.js.
    Sans JavaScript, toutes les questions restent visibles et les thèmes sont de simples ancres.
--}}
@php
    use App\Support\Site;
    $groups = [
        'commencer' => ['Commencer', [
            ['Faut-il installer une application ?', "Non. Alodo s'ouvre avec un lien. Vous pouvez l'ajouter à votre écran d'accueil."],
            ['Combien de temps pour créer mon groupe ?', 'Environ 5 minutes, avec la liste de vos membres et vos règles.'],
            ['Les membres doivent-ils créer un compte ?', 'Ils reçoivent un lien sur WhatsApp et entrent avec leur numéro de téléphone.'],
            ['Les membres doivent-ils payer ?', "Non. Seul le groupe choisit une offre, et c'est gratuit jusqu'à 15 membres. Voir <a href=\"".e(Site::url('tarifs'))."\" class=\"lien\">les tarifs par groupe</a>."],
            ['Je peux gérer plusieurs groupes ?', "Oui. Une seule personne peut être trésorière d'un groupe et simple membre d'un autre."],
        ]],
        'argent' => ['Argent et sécurité', [
            ["Où va l'argent des cotisations ?", 'Dans la caisse ou sur le compte du groupe. Jamais chez Alodo. Voir <a href="'.e(Site::url('securite')).'" class="lien">comment Alodo protège votre groupe</a>.'],
            ['Et si Alodo ferme un jour ?', "Votre argent n'est pas chez nous, donc il ne risque rien. Vous pouvez télécharger tout votre historique en PDF."],
            ['Et si le trésorier part ?', "L'historique reste au groupe. Le président désigne un nouveau trésorier."],
            ['Le trésorier peut-il tricher ?', 'Chaque modification est enregistrée et chaque membre voit son propre solde. Une erreur se voit tout de suite.'],
            ['Le responsable peut-il prendre une commission ?', "Oui, si votre groupe fonctionne ainsi. Elle est fixée à la création (montant fixe, pourcentage ou une part), affichée avant que vous rejoigniez, et détaillée sur chaque reçu. C'est le responsable qui la fixe. S'il la change, chaque membre est prévenu et le changement reste dans l'historique. Cette commission va au responsable, pas à Alodo."],
            ["Est-ce que c'est légal ?", "Oui, pour les tontines entre membres qui se connaissent. Alodo refuse les tontiniers et l'Adogbè."],
        ]],
        'utilisation' => ['Utilisation', [
            ['Ça marche sans internet ?', 'Le trésorier peut noter les cotisations hors connexion. Tout se synchronise quand le réseau revient.'],
            ['Ça consomme beaucoup de data ?', 'Non. Alodo est fait pour la 3G et les petits téléphones.'],
            ["Un membre n'a pas de smartphone ?", 'Le trésorier note pour lui et lui transmet son reçu, sur WhatsApp ou de vive voix.'],
            ["Comment est fixé l'ordre des tours ?", 'Par tirage au sort ou dans l\'ordre que le groupe choisit, et chaque membre le voit. Voir <a href="'.e(Site::url('tontine-rotative')).'" class="lien">l\'ordre des tours d\'une tontine rotative</a>.'],
            ['Je peux mettre mes propres règles de pénalité ?', "Oui : montant fixe, pourcentage, délai de grâce. C'est votre groupe, ce sont vos règles."],
            ['Le paiement Mobile Money se fait dans Alodo ?', "Bientôt. Pour l'instant, vous payez comme d'habitude et Alodo enregistre le paiement."],
        ]],
        'abonnement' => ['Abonnement', [
            ["Comment payer l'abonnement ?", 'Par MTN MoMo, Moov Money ou Celtiis Cash.'],
            ['Puis-je arrêter quand je veux ?', 'Oui, sans engagement.'],
            ["C'est quoi, l'offre membre fondateur ?", '30 places : 3 000 FCFA pour 3 mois, puis 1 500 FCFA par mois pendant 1 an.'],
        ]],
    ];
@endphp
<x-site.layout page="faq">
    <x-slot:head>
        {{-- Les mêmes questions que la page, en texte simple (les liens sont retirés). --}}
        <x-site.donnees-structurees :data="[
            '@type' => 'FAQPage',
            'mainEntity' => collect($groups)->flatMap(fn ($group) => $group[1])->map(fn ($qa) => [
                '@type' => 'Question',
                'name' => $qa[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => html_entity_decode(strip_tags($qa[1]), ENT_QUOTES)],
            ])->values()->all(),
        ]" />
    </x-slot:head>

    <section class="bg-brume">
        <div class="site-conteneur flex flex-col items-center gap-7 pb-14 pt-12 text-center lg:pb-[72px] lg:pt-[88px]">
            <div class="flex flex-col items-center gap-[18px]">
                <p class="etiquette text-rouge-texte">FAQ</p>
                <h1 class="titre-xl max-w-[820px]">Vos questions, nos réponses.</h1>
                <p class="texte-l max-w-[720px] text-encre-doux">Tout ce qu'il faut savoir avant de créer votre groupe.</p>
            </div>
            <label class="flex h-14 w-full max-w-[600px] items-center gap-3 rounded-full border border-bordure bg-white px-[18px] focus-within:border-encre">
                <x-site.icone nom="search" class="size-5 text-encre-doux" />
                <span class="sr-only">Chercher une question</span>
                <input type="search" placeholder="Chercher une question" class="w-full bg-transparent text-base outline-none placeholder:text-encre-doux" data-faq-recherche>
            </label>
            <nav class="flex flex-wrap justify-center gap-2" aria-label="Thèmes">
                @foreach ($groups as $id => [$title])
                    <a href="#{{ $id }}" @class(['rounded-full px-3.5 py-2 text-sm font-semibold', 'bg-encre text-white' => $loop->first, 'border border-bordure bg-white hover:border-encre' => ! $loop->first])>{{ $title }}</a>
                @endforeach
            </nav>
        </div>
    </section>

    <section class="site-conteneur site-section flex flex-col gap-12 lg:gap-16">
        @foreach ($groups as $id => [$title, $questions])
            <div id="{{ $id }}" class="grid scroll-mt-24 gap-4 lg:grid-cols-[300px_1fr] lg:gap-16" data-faq-groupe>
                <h2 class="titre-m">{{ $title }}</h2>
                <div>
                    @foreach ($questions as [$question, $answer])
                        <x-site.question :question="$question" :ouvert="$loop->first && $loop->parent->index < 2">{!! $answer !!}</x-site.question>
                    @endforeach
                </div>
            </div>
        @endforeach
        <p class="text-center text-encre-doux" data-faq-vide hidden>Aucune question ne correspond. <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="lien">Posez-la-nous sur WhatsApp</a>.</p>
    </section>

    <section class="site-conteneur pb-16 lg:pb-28">
        <div class="flex flex-col gap-6 rounded-[28px] bg-encre p-7 text-white md:flex-row md:items-center md:gap-8 lg:px-12 lg:py-10">
            <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-whatsapp text-encre"><x-site.icone nom="wa" class="size-[27px]" /></span>
            <div class="flex flex-1 flex-col gap-1.5">
                <h2 class="titre-m">Encore une question ?</h2>
                <p class="text-white/75">Écrivez-nous sur WhatsApp, une vraie personne vous répond.</p>
            </div>
            <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="btn btn-whatsapp px-7"><x-site.icone nom="wa" class="size-[22px]" /> Écrire sur WhatsApp</a>
        </div>
    </section>
</x-site.layout>
