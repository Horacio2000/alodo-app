{{--
    Page Rejoindre (Figma : « 7 · Rejoindre ») : ce que voit un membre invité par son trésorier.
    Les crochets [..] seront remplacés par les vraies données de l'invitation dans un prochain lot.

    Aujourd'hui, un membre ouvre son espace avec le lien personnel reçu sur WhatsApp (/a/{jeton}, lot 2).
    Retrouver son espace avec son seul numéro demande un code de connexion : ce n'est pas encore construit,
    donc le champ est affiché mais désactivé, avec une explication. On ne promet pas ce qui ne marche pas.
--}}
@php use App\Support\Site; @endphp
<x-site.layout page="rejoindre" fond="bg-brume">

    <section class="flex justify-center px-5 pb-16 pt-10 lg:pb-24 lg:pt-20">
        <div class="flex w-full max-w-[560px] flex-col gap-5">
            <div class="flex flex-col items-center gap-3.5 rounded-[28px] bg-white p-7 text-center lg:p-10">
                <x-site.icone nom="motif-invitation" class="size-16" />
                <p class="text-encre-doux"><span class="a-remplir">[Nom du trésorier]</span> vous invite dans</p>
                <h1 class="titre-xl"><span class="a-remplir">[nom du groupe]</span>.</h1>
                <ul class="flex flex-wrap justify-center gap-2">
                    @foreach (['[X] membres', '[montant] par semaine', 'Tour [X] sur [Y]'] as $chip)
                        <li class="rounded-full bg-brume px-3 py-1.5 text-sm font-semibold">{{ $chip }}</li>
                    @endforeach
                </ul>
            </div>

            <ul class="rounded-3xl bg-white px-6 py-2 lg:px-8">
                @foreach ([['book', 'Alodo est le cahier de votre groupe, sur votre téléphone.'], ['user', 'Vous y voyez votre solde, vos reçus et votre date de tour.'], ['gift', "C'est gratuit pour vous, et Alodo ne touche jamais votre argent."]] as [$icon, $text])
                    <li class="flex items-center gap-3.5 border-b border-bordure py-3.5 last:border-0">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-rouge-clair text-rouge-texte"><x-site.icone :nom="$icon" class="size-[19px]" /></span>
                        <span>{{ $text }}</span>
                    </li>
                @endforeach
            </ul>

            <x-site.ecouter-fon />

            <div class="flex flex-col gap-3.5 rounded-3xl bg-white p-6 lg:p-8">
                <label for="phone" class="etiquette-champ">Votre numéro de téléphone</label>
                <input id="phone" type="tel" disabled placeholder="Ex. +229 •• •• •• ••" class="champ min-h-[52px] rounded-[14px] border-[1.5px] disabled:cursor-not-allowed disabled:bg-brume">
                <p class="text-sm leading-5 text-encre-doux">Entrez le numéro que votre trésorier a enregistré.</p>
                <button type="button" disabled class="btn btn-primaire w-full px-7 disabled:cursor-not-allowed disabled:opacity-60">Voir mon espace <x-site.fleche /></button>
                <p class="rounded-2xl bg-sable/60 px-4 py-3 text-sm leading-5">Bientôt disponible. En attendant, ouvrez le <strong>lien personnel</strong> que votre trésorier vous a envoyé sur WhatsApp : il mène directement à votre espace.</p>
            </div>

            <p class="flex items-center justify-center gap-2.5 text-center text-sm leading-5 text-encre-doux">
                <x-site.icone nom="shield" class="size-[18px] text-vert" />
                <span>Vous aussi, vous gérez un groupe ? <a href="{{ route('register') }}" class="lien">Créez-le gratuitement.</a></span>
            </p>
        </div>
    </section>
</x-site.layout>
