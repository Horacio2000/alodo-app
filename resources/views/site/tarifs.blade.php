{{-- Page Tarifs (Figma : « 2 · Tarifs »). Prix de la maquette : à garder en accord avec config/alodo.php. --}}
@php use App\Support\Site; @endphp
<x-site.layout page="tarifs">

    <section class="site-conteneur flex flex-col gap-10 pb-12 pt-10 lg:pt-[88px]">
        <div class="flex flex-col gap-[18px]">
            <p class="etiquette text-rouge-texte">Tarifs</p>
            <h1 class="titre-xl max-w-[900px]">Un prix pour tout le groupe. Pas pour chaque membre.</h1>
            <p class="texte-l max-w-[720px] text-encre-doux">Commencez gratuitement. Payez seulement quand votre groupe grandit, par Mobile Money.</p>
        </div>
        <div class="flex flex-col gap-5 rounded-3xl bg-rouge p-7 text-white lg:flex-row lg:items-center lg:justify-between lg:p-8">
            <div class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <p class="etiquette">Membre fondateur</p>
                    <x-site.places-fondateur class="text-xs" />
                </div>
                <p class="titre-m max-w-[760px]">3 000 FCFA pour 3 mois, puis 1 500 FCFA par mois pendant 1 an. Un prix réduit, et votre avis compte pour la suite du produit.</p>
            </div>
            <a href="{{ route('register') }}" class="btn btn-clair shrink-0 self-start px-7 lg:self-center">Réserver ma place <x-site.fleche /></a>
        </div>
    </section>

    <section class="site-conteneur flex flex-col gap-6 pb-16 lg:pb-28">
        {{-- SEO étape 3 : deux offres, celles que l'application applique vraiment (config/alodo.php, « subscription »).
             Toutes les fonctions sont dans les deux offres : seule la limite de 15 membres actifs les sépare. --}}
        <h2 class="sr-only">Les offres</h2>
        <div class="grid gap-4 md:grid-cols-2 lg:gap-6">
            @foreach ([
                ['Gratuit', null, '0 FCFA', null, "Jusqu'à 15 membres actifs. Tout Alodo pour démarrer.", ['Cotisations, tours et pénalités', 'Reçus et rappels WhatsApp', 'Espace membre pour chacun', 'Bilan du cycle en PDF'], false],
                ['Abonnement', 'Au-delà de 15 membres', '2 000 FCFA', 'par mois', 'Un seul prix pour tout le groupe, quel que soit le nombre de membres.', ['Tout ce qui est gratuit', 'Autant de membres que nécessaire', 'Pour 1, 3 ou 12 mois'], true],
            ] as [$name, $badge, $price, $period, $text, $features, $dark])
                <div @class(['site-carte gap-5', 'bg-encre text-white' => $dark, 'border border-bordure bg-white' => ! $dark])>
                    <div class="flex items-center justify-between gap-2">
                        <p @class(['etiquette', 'text-encre-doux' => ! $dark])>{{ $name }}</p>
                        @if ($badge)
                            <span class="rounded-full bg-rouge px-2.5 py-1 text-xs font-semibold">{{ $badge }}</span>
                        @endif
                    </div>
                    <div class="flex flex-col gap-2">
                        <p class="flex items-baseline gap-2"><span class="font-display text-[40px] font-semibold leading-[44px] tracking-[-1px]">{{ $price }}</span>
                            @if ($period)<span @class(['text-encre-doux' => ! $dark])>{{ $period }}</span>@endif
                        </p>
                        <p @class(['text-encre-doux' => ! $dark])>{{ $text }}</p>
                    </div>
                    <hr @class(['border-bordure' => ! $dark, 'border-white/15' => $dark])>
                    <ul class="flex flex-col gap-3">
                        @foreach ($features as $feature)
                            <li class="flex gap-2.5"><x-site.icone nom="check" :class="'mt-0.5 size-5 '.($dark ? 'text-rouge' : 'text-vert')" /> {{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('register') }}" @class(['btn mt-auto px-7', 'btn-primaire' => $dark, 'btn-contour border-[1.5px]' => ! $dark])>Commencer gratuitement <x-site.fleche /></a>
                </div>
            @endforeach
        </div>
        <div class="grid gap-4 md:grid-cols-3 lg:gap-6">
            @foreach ([
                ['users', 'Un seul abonnement', 'Pour tout le groupe. Les membres ne paient rien.'],
                ['phone', 'Mobile Money', 'Payez par MTN MoMo, Moov Money ou Celtiis Cash.'],
                ['unlock', 'Sans engagement', 'Vous arrêtez quand vous voulez, et vous gardez votre bilan en PDF.'],
            ] as [$icon, $title, $text])
                <div class="flex h-full items-start gap-3.5 rounded-[20px] bg-brume p-5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white"><x-site.icone :nom="$icon" class="size-[19px]" /></span>
                    <div><p class="font-semibold">{{ $title }}</p><p class="text-sm leading-5 text-encre-doux">{{ $text }}</p></div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Comparatif --}}
    <section class="bg-brume">
        <div class="site-conteneur site-section flex flex-col gap-10">
            <x-site.titre-section etiquette="Comparatif" titre="Cahier + WhatsApp, ou Alodo ?" />
            <div class="overflow-hidden rounded-3xl bg-white">
                <table class="w-full text-left">
                    <thead class="etiquette">
                        <tr class="border-b border-bordure">
                            <th scope="col" class="p-5 lg:px-8"><span class="sr-only">Critère</span></th>
                            <th scope="col" class="p-5 text-encre-doux lg:px-8">Cahier + WhatsApp</th>
                            <th scope="col" class="p-5 text-rouge-texte lg:px-8">Alodo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ([
                            ['Calculs', 'À la main, chaque semaine', 'Automatiques'],
                            ['Preuve de paiement', 'La parole de chacun', 'Un reçu WhatsApp'],
                            ['Si le cahier se perd', 'Tout est perdu', 'Tout est sauvegardé'],
                            ['Solde des membres', 'Il faut demander au trésorier', 'Chacun le voit sur son téléphone'],
                            ['Prix', 'Gratuit, mais des heures perdues', "Gratuit jusqu'à 15 membres"],
                        ] as [$criteria, $before, $after])
                            <tr class="border-b border-bordure last:border-0">
                                <th scope="row" class="p-5 align-top font-semibold lg:px-8">{{ $criteria }}</th>
                                <td class="p-5 align-top text-encre-doux lg:px-8"><span class="flex gap-2"><x-site.icone nom="x" class="mt-0.5 size-[18px]" /> {{ $before }}</span></td>
                                <td class="p-5 align-top font-semibold lg:px-8"><span class="flex gap-2"><x-site.icone nom="check" class="mt-0.5 size-5 text-vert" /> {{ $after }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Questions sur le paiement --}}
    <section class="site-conteneur site-section grid gap-10 lg:grid-cols-[1fr_560px]">
        <x-site.titre-section etiquette="Questions fréquentes" titre="Questions sur le paiement">
            <p class="text-encre-doux">Une autre question ? <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="lien">Écrivez-nous sur WhatsApp</a>, une personne vous répond.</p>
            <p class="text-encre-doux">Voir aussi <a href="{{ Site::url('faq') }}" class="lien">toutes les questions sur l'abonnement</a>, <a href="{{ Site::url('securite') }}" class="lien">pourquoi l'argent ne passe pas par Alodo</a> et <a href="{{ Site::url('tontine-rotative') }}" class="lien">l'exemple d'une tontine rotative de 20 membres</a>.</p>
        </x-site.titre-section>
        <div>
            <x-site.question question="Comment je paie l'abonnement ?" :ouvert="true">Par Mobile Money, depuis le compte du groupe ou du trésorier.</x-site.question>
            <x-site.question question="Que se passe-t-il si mon groupe dépasse 15 membres ?">Alodo vous prévient avant d'ajouter le 16ᵉ membre. Vous prenez l'abonnement, ou vous restez à 15 membres actifs.</x-site.question>
            <x-site.question question="Et si j'arrête de payer ?">Vos données restent visibles et vous pouvez télécharger votre bilan. Vous ne pouvez simplement plus ajouter de membre au-delà de 15.</x-site.question>
            <x-site.question question="Y a-t-il des frais cachés ?">Non. Le prix affiché est le prix payé.</x-site.question>
        </div>
    </section>

    <x-site.appel-final />
</x-site.layout>
