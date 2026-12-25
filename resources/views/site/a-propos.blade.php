{{--
    Page À propos : l'histoire d'Alodo, d'après ce que Horacio a raconté (25/12/2026).
    Ses choix : pas de photo, son nom seul, on ne dit pas où il vit. Villes : Lokossa et Cotonou.
    Rien n'est inventé : chaque scène vient de son récit (sa mère, les cahiers, le point, les agences de Mutuelle).
--}}
@php use App\Support\Site; @endphp
<x-site.layout page="a-propos">

    <section class="site-conteneur flex flex-col gap-[18px] pb-12 pt-10 lg:pb-16 lg:pt-[88px]">
        <p class="etiquette text-rouge-texte">À propos</p>
        <h1 class="titre-xl max-w-[900px]">Alodo est né autour d'une table de tontine.</h1>
        <p class="texte-l max-w-[760px] text-encre-doux">Pas dans une banque, pas dans un bureau : dans les réunions où des familles du Bénin mettent leur argent en commun, chaque semaine, depuis des générations.</p>
    </section>

    {{-- L'histoire --}}
    <section class="bg-brume">
        <div class="site-conteneur site-section grid gap-10 lg:grid-cols-[300px_1fr] lg:gap-16">
            <div class="flex flex-col gap-2.5">
                <p class="etiquette text-rouge-texte">L'histoire</p>
                <h2 class="titre-l">Le cahier, le point, et ma mère.</h2>
            </div>
            <div class="texte-l flex max-w-[760px] flex-col gap-6">
                <p>J'étais au collège quand j'ai commencé à suivre ma mère à ses réunions de tontine, à Lokossa comme à Cotonou. Elle militait dans ses groupes avec une énergie que je n'ai jamais oubliée : convaincre une voisine de cotiser, rappeler une date, rassurer quelqu'un qui doutait.</p>
                <p>Et puis il y avait les cahiers. Les responsables arrivaient avec leurs gros cahiers, des feuilles volantes glissées entre les pages, des colonnes tracées à la règle. Le moment le plus long, c'était toujours le point. Qui a payé ? Qui est en retard ? Combien reste-t-il dans la caisse ? On recomptait à la main, ligne par ligne. Parfois, on ne retombait pas sur le même chiffre, et la réunion s'étirait.</p>
                <p>Plus tard, j'ai retrouvé la même scène dans des agences de Mutuelle : des cahiers, des feuilles Excel qui passent d'un ordinateur à l'autre, des responsables qui m'ont confié leur fatigue. Tenir les comptes de dizaines de personnes, sans erreur et sans soupçon, c'est un travail lourd, et ils le font souvent seuls.</p>
                <p>Personne ne trichait. Le cahier ne suffisait plus, tout simplement.</p>
                <p class="font-semibold">Ces groupes sont précieux : on y prépare une rentrée scolaire, on y lance un petit commerce, on y soutient un membre dans un deuil. Ils reposent sur la confiance. Et la confiance mérite des comptes clairs.</p>
            </div>
        </div>
    </section>

    {{-- Ce que nous construisons --}}
    <section class="site-conteneur site-section grid gap-10 lg:grid-cols-[300px_1fr] lg:gap-16">
        <div class="flex flex-col gap-2.5">
            <p class="etiquette text-rouge-texte">Ce que nous construisons</p>
            <h2 class="titre-l">L'outil qui manquait à ces réunions.</h2>
        </div>
        <div class="texte-l flex max-w-[760px] flex-col gap-6">
            <p>Devenu développeur, j'ai voulu donner aux trésoriers, aux présidents et aux responsables de Mutuelle ce que je n'avais pas vu dans ces réunions : un outil simple qui fait les calculs à leur place.</p>
            <p>Alodo calcule les cotisations, les tours, les retards et la caisse sociale. Chaque membre reçoit son reçu sur WhatsApp et voit son propre compte sur son téléphone. Le point de fin de réunion se fait en un coup d'œil.</p>
            <p>Et Alodo ne touche jamais l'argent du groupe : il reste dans votre caisse ou sur votre compte. <a href="{{ Site::url('securite') }}" class="lien">Nous tenons les comptes, vous gardez la main</a>.</p>
        </div>
    </section>

    {{-- Comment nous travaillons --}}
    <section class="bg-brume">
        <div class="site-conteneur site-section flex flex-col gap-10">
            <x-site.titre-section etiquette="Comment nous travaillons" titre="Avec les groupes, pas à leur place." />
            <div class="grid gap-4 md:grid-cols-3 lg:gap-6">
                @foreach ([
                    ['users', 'À l\'écoute des groupes', 'Alodo est en test avec ses premiers groupes. Leurs remarques décident des prochaines fonctions.'],
                    ['phone', 'Pour les vrais téléphones', 'Alodo marche en 3G, sur les petits écrans, et même sans réseau.'],
                    ['book', 'Les mots de votre cahier', 'Cotisation, tour, caisse, pénalité : pas de jargon de banque.'],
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

    {{-- Appel à l'action, signé --}}
    <section class="site-conteneur site-section">
        <div class="flex max-w-[860px] flex-col gap-6">
            <p class="etiquette text-rouge-texte">À vous</p>
            <h2 class="titre-l">Et si votre prochain point de réunion se faisait sans recompter ?</h2>
            <p class="texte-l text-encre-doux">Si vous tenez le cahier de votre tontine, de votre association ou de votre Mutuelle, Alodo a été fait pour vous. Créez votre groupe ce soir, ajoutez vos membres, et à la prochaine réunion, montrez-leur leurs comptes sur leur téléphone. C'est gratuit jusqu'à 15 membres.</p>
            <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:gap-6">
                <a href="{{ route('register') }}" class="btn btn-primaire px-7">Créer mon groupe gratuitement <x-site.fleche /></a>
                <a href="{{ Site::url('guides') }}" class="flex items-center gap-2 font-semibold hover:text-rouge-texte">Voir les guides pas à pas <x-site.icone nom="arrow" class="size-[18px]" /></a>
            </div>
            <p class="border-l-4 border-rouge pl-4">
                <span class="block font-semibold">Horacio Sossou</span>
                <span class="text-encre-doux">Fondateur d'Alodo. Une question ? <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="lien">Écrivez-moi sur WhatsApp</a>.</span>
            </p>
        </div>
    </section>

    <x-site.appel-final />
</x-site.layout>
