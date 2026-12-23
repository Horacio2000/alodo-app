{{--
    Page Association et caisse sociale (SEO, docs/seo.md : « une page par type de groupe »).
    Chaque phrase décrit ce que l'application fait vraiment :
    - rôles président / trésorier / membre (GroupPolicy) ;
    - caisse sociale : entrées, sorties avec motif (SocialFundService::REASONS), contribution fixe facultative (RM-14),
      pénalités versées à la caisse si le groupe le décide (RM-13), solde visible par chaque membre du groupe ;
    - annulation visible plutôt qu'effacement ; bilan PDF ; Mutuelle (F-26).
    Alodo note les sorties, il ne sort pas l'argent : on ne dit pas le contraire.
--}}
@php
    use App\Services\Ledger\SocialFundService;
    use App\Support\Site;
@endphp
<x-site.layout page="association">

    <section class="site-conteneur grid items-center gap-12 pb-16 pt-10 lg:grid-cols-[1fr_420px] lg:gap-16 lg:pb-24 lg:pt-[72px]">
        <div class="flex flex-col items-start gap-7">
            <div class="flex flex-col gap-[18px]">
                <p class="etiquette text-rouge-texte">Association et caisse sociale</p>
                <h1 class="titre-xl">Cotisations et caisse sociale, suivies par tout le bureau.</h1>
                <p class="texte-l text-encre-doux">Le trésorier enregistre, le président contrôle, chaque membre suit son compte. Les cotisations, les pénalités et chaque sortie de la caisse sont notées, avec leur motif.</p>
            </div>
            <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:gap-6">
                <a href="{{ route('register') }}" class="btn btn-primaire px-7">Créer mon association gratuitement <x-site.fleche /></a>
                <a href="#caisse" class="flex items-center gap-2 font-semibold hover:text-rouge-texte"><x-site.icone nom="play" class="size-5" /> Voir la caisse sociale</a>
            </div>
        </div>
        <div class="flex min-h-[300px] items-center justify-center rounded-[28px] bg-brume lg:min-h-[380px]" aria-hidden="true">
            <x-site.icone nom="motif-association" class="size-40 lg:size-52" />
        </div>
    </section>

    {{-- Fonctionnalités clés --}}
    <section class="bg-brume">
        <div class="site-conteneur site-section flex flex-col gap-10">
            <x-site.titre-section etiquette="Ce qui compte pour une association" titre="Tout le bureau voit la même chose." />
            <div class="grid gap-4 md:grid-cols-2 lg:gap-6">
                @foreach ([
                    ['users', 'Un rôle pour chacun', 'Le président et le trésorier gèrent, les membres consultent leur propre compte.'],
                    ['calc', 'Les pénalités de retard, calculées', 'La règle est écrite une fois. Les pénalités payées peuvent alimenter la caisse sociale.'],
                    ['history', 'Un historique qu\'on ne peut pas effacer', 'Une erreur se corrige par une annulation, visible de tous.'],
                    ['file', "Le bilan pour l'assemblée générale", 'Le résumé des cotisations et de la caisse, en PDF, prêt à partager.'],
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

    {{-- Caisse sociale --}}
    <section id="caisse" class="scroll-mt-20 bg-encre text-white">
        <div class="site-conteneur site-section grid items-center gap-12 lg:grid-cols-2">
            <div class="flex flex-col gap-8">
                <x-site.titre-section etiquette="Caisse sociale" titre="Une réserve commune, des comptes clairs." :clair="true">
                    <p class="texte-l text-white/85">Quand un membre traverse un événement, le bureau sort l'argent de la caisse et le note dans Alodo, avec son motif. Chaque membre voit le solde de la caisse et chaque sortie.</p>
                </x-site.titre-section>
                <ul class="flex flex-col gap-3">
                    @foreach (['Une contribution fixe par période, si votre association le décide.', 'Les pénalités payées versées à la caisse, si vous le choisissez.', 'Le solde calculé à partir de chaque entrée et de chaque sortie.'] as $text)
                        <li class="flex gap-2.5"><x-site.icone nom="check" class="mt-0.5 size-5 text-rouge" /> {{ $text }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="rounded-[28px] bg-white/5 p-6 lg:p-8">
                <p class="etiquette">Motifs de sortie</p>
                <ul class="mt-5 flex flex-wrap gap-2.5">
                    @foreach (SocialFundService::REASONS as $reason)
                        <li class="rounded-full border border-white/40 px-4 py-2 font-semibold">{{ $reason }}</li>
                    @endforeach
                </ul>
                <p class="mt-6 text-sm leading-5 text-white/75">Alodo ne sort pas d'argent : il note la sortie décidée par votre bureau.</p>
            </div>
        </div>
    </section>

    {{-- Exemple chiffré --}}
    <section class="site-conteneur site-section flex flex-col gap-10">
        <x-site.titre-section etiquette="Exemple chiffré" titre="40 membres : 1 500 F de cotisation et 500 F pour la caisse, chaque mois.">
            <p class="texte-l max-w-[820px] text-encre-doux">Alodo sépare la cotisation et la caisse sociale, et calcule les deux. Pour 40 membres, <a href="{{ Site::url('tarifs') }}" class="lien">l'abonnement coûte 2 000 FCFA par mois</a> pour tout le groupe.</p>
        </x-site.titre-section>
        <dl class="grid gap-3 sm:grid-cols-3">
            @foreach ([['60 000 F', 'de cotisations par mois'], ['20 000 F', 'pour la caisse sociale par mois'], ['40', 'membres, chacun avec son compte']] as [$value, $label])
                <div class="rounded-2xl bg-brume p-5">
                    <dt class="sr-only">{{ $label }}</dt>
                    <dd class="font-display text-3xl font-semibold">{{ $value }}</dd>
                    <dd class="text-sm leading-5 text-encre-doux">{{ $label }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="text-encre-doux">L'argent reste dans la caisse ou sur le compte de votre association : <a href="{{ Site::url('securite') }}" class="lien">pourquoi l'argent ne passe pas par Alodo</a>.</p>
    </section>

    {{-- Questions --}}
    <section class="site-conteneur site-section grid gap-10 pt-0 lg:grid-cols-[1fr_560px] lg:pt-0">
        <x-site.titre-section etiquette="Questions fréquentes" titre="Vos questions sur l'association et la caisse sociale.">
            <p class="text-encre-doux"><a href="{{ Site::url('faq') }}" class="lien">Toutes les questions sur Alodo</a>. Autres types de groupes : <a href="{{ Site::url('tontine-rotative') }}" class="lien">tontine rotative</a>, <a href="{{ Site::url('tontine-epargne') }}" class="lien">tontine d'épargne</a>.</p>
        </x-site.titre-section>
        <div>
            <x-site.question question="Qui peut noter une sortie de la caisse ?" :ouvert="true">Le président ou le trésorier. La sortie est inscrite avec son motif, et elle reste dans l'historique.</x-site.question>
            <x-site.question question="Les membres voient-ils la caisse sociale ?">Oui : chaque membre du groupe voit son solde et ses mouvements.</x-site.question>
            <x-site.question question="La caisse sociale est-elle obligatoire ?">Non. Elle est activée par défaut pour une association, et le président ou le trésorier peut la désactiver dans les règles du groupe.</x-site.question>
            <x-site.question question="Nous gérons plusieurs groupes : comment faire ?">Créez une Mutuelle : elle réunit vos groupes sur une seule page, que vous partagez avec un lien.</x-site.question>
        </div>
    </section>

    <x-site.appel-final bouton="Créer mon association gratuitement" />
</x-site.layout>
