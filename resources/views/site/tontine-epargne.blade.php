{{--
    Page Tontine d'épargne (SEO, docs/seo.md : « une page par type de groupe »).
    Même modèle que la page Tontine rotative. Chaque phrase décrit ce que l'application fait vraiment :
    - le total de chaque membre (MemberLedger), ses retards, ses reçus WhatsApp, le bilan PDF ;
    - pénalité facultative (0 par défaut) et délai de grâce de 7 jours (config/tontine_types.php) ;
    - chacun voit son propre compte ; les autres seulement si le groupe le décide (balances_visible_to_members).
    Alodo n'enregistre pas la remise de l'épargne : on ne le promet pas.
--}}
@php use App\Support\Site; @endphp
<x-site.layout page="tontine-epargne">

    <section class="site-conteneur grid items-center gap-12 pb-16 pt-10 lg:grid-cols-[1fr_420px] lg:gap-16 lg:pb-24 lg:pt-[72px]">
        <div class="flex flex-col items-start gap-7">
            <div class="flex flex-col gap-[18px]">
                <p class="etiquette text-rouge-texte">Tontine d'épargne</p>
                <h1 class="titre-xl">Le total de chacun, à jour, sans cahier.</h1>
                <p class="texte-l text-encre-doux">Chaque membre met de côté à son rythme. Alodo tient son total épargné, ses retards et ses reçus. À la date fixée par le groupe, chacun sait ce qui lui revient.</p>
            </div>
            <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:gap-6">
                <a href="{{ route('register') }}" class="btn btn-primaire px-7">Créer ma tontine gratuitement <x-site.fleche /></a>
                <a href="#exemple" class="flex items-center gap-2 font-semibold hover:text-rouge-texte"><x-site.icone nom="play" class="size-5" /> Voir un exemple</a>
            </div>
        </div>
        <div class="flex min-h-[300px] items-center justify-center rounded-[28px] bg-brume lg:min-h-[380px]" aria-hidden="true">
            <x-site.icone nom="motif-epargne" class="size-40 lg:size-52" />
        </div>
    </section>

    {{-- Fonctionnalités clés --}}
    <section class="bg-brume">
        <div class="site-conteneur site-section flex flex-col gap-10">
            <x-site.titre-section etiquette="Ce qui compte pour une tontine d'épargne" titre="Chaque franc noté, chaque membre informé." />
            <div class="grid gap-4 md:grid-cols-2 lg:gap-6">
                @foreach ([
                    ['wallet', 'Le total épargné de chaque membre', 'Alodo additionne les cotisations de chacun. Plus de calcul à refaire à la fin.'],
                    ['wa', 'Un reçu WhatsApp à chaque dépôt', "Chaque membre garde la preuve de ce qu'il a mis de côté."],
                    ['bell', 'Les retards, vus tout de suite', 'Un délai de grâce, et une pénalité seulement si votre groupe le décide.'],
                    ['file', 'Le bilan en PDF', "Le résumé de chaque membre, prêt à montrer le jour de la remise."],
                ] as [$icon, $title, $text])
                    <div class="site-carte bg-white">
                        <span class="pastille-icone bg-brume"><x-site.icone :nom="$icon" class="size-[23px]" /></span>
                        <h3 class="titre-m">{{ $title }}</h3>
                        <p class="text-encre-doux">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Exemple chiffré --}}
    <section id="exemple" class="scroll-mt-20 bg-encre text-white">
        <div class="site-conteneur site-section grid items-center gap-12 lg:grid-cols-2">
            <div class="flex flex-col gap-8">
                <x-site.titre-section etiquette="Exemple chiffré" titre="15 membres × 1 000 FCFA par jour." :clair="true">
                    <p class="texte-l text-white/85">Alodo tient le total de chacun, jour après jour. Pour 15 membres, <a href="{{ Site::url('tarifs') }}" class="font-semibold underline underline-offset-2">Alodo est gratuit</a>.</p>
                </x-site.titre-section>
                <dl class="grid grid-cols-3 gap-3">
                    @foreach ([['30 000 F', 'par membre et par mois'], ['15', 'membres'], ['450 000 F', 'épargnés par le groupe chaque mois']] as [$value, $label])
                        <div class="rounded-2xl bg-white/7 p-4">
                            <dt class="sr-only">{{ $label }}</dt>
                            <dd class="font-display text-2xl font-semibold leading-9 lg:text-[30px]">{{ $value }}</dd>
                            <dd class="text-sm leading-5 text-white/75">{{ $label }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
            <div class="flex flex-col gap-4 rounded-[28px] bg-white/5 p-6 lg:p-8">
                <p class="etiquette">Ce que voit Koffi sur son téléphone</p>
                <dl class="flex flex-col gap-3">
                    @foreach ([['Total épargné', '22 000 F'], ['Jours payés', '22 sur 25'], ['En retard', '3 jours'], ['Dernier reçu', 'aujourd\'hui, 1 000 F']] as [$label, $value])
                        <div class="flex items-center justify-between gap-4 border-b border-white/15 pb-3 last:border-0">
                            <dt class="text-white/75">{{ $label }}</dt>
                            <dd class="font-semibold">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="text-sm leading-5 text-white/75">Personnage d'illustration : un exemple, pas un client.</p>
            </div>
        </div>
    </section>

    {{-- L'argent --}}
    <section class="site-conteneur site-section flex flex-col gap-6">
        <x-site.titre-section etiquette="L'argent" titre="L'épargne reste dans la caisse du groupe.">
            <p class="texte-l max-w-[820px] text-encre-doux">Alodo tient les comptes, jamais l'argent. Les dépôts restent dans la caisse ou sur le compte de votre groupe, et le jour de la remise, vous rendez l'argent comme d'habitude. <a href="{{ Site::url('securite') }}" class="lien">Comment Alodo protège votre groupe</a>.</p>
        </x-site.titre-section>
    </section>

    {{-- Questions --}}
    <section class="site-conteneur site-section grid gap-10 pt-0 lg:grid-cols-[1fr_560px] lg:pt-0">
        <x-site.titre-section etiquette="Questions fréquentes" titre="Vos questions sur la tontine d'épargne.">
            <p class="text-encre-doux"><a href="{{ Site::url('faq') }}" class="lien">Toutes les questions sur Alodo</a>. Autres types de groupes : <a href="{{ Site::url('tontine-rotative') }}" class="lien">tontine rotative</a>, <a href="{{ Site::url('association') }}" class="lien">association et caisse sociale</a>.</p>
        </x-site.titre-section>
        <div>
            <x-site.question question="Quand chacun récupère-t-il son épargne ?" :ouvert="true">À la date choisie par votre groupe. Alodo vous donne le total de chaque membre ; vous lui remettez l'argent comme d'habitude.</x-site.question>
            <x-site.question question="Un membre peut-il épargner plus que les autres ?">Oui : il prend plusieurs mains, et sa cotisation est multipliée d'autant.</x-site.question>
            <x-site.question question="Les membres voient-ils le total des autres ?">Seulement si votre groupe le décide. Sinon, chacun voit son propre compte.</x-site.question>
            <x-site.question question="Et si un membre est en retard ?">Alodo le signale au trésorier et prépare le rappel WhatsApp. La pénalité ne s'applique que si votre groupe en a fixé une.</x-site.question>
        </div>
    </section>

    <x-site.appel-final bouton="Créer ma tontine gratuitement" />
</x-site.layout>
