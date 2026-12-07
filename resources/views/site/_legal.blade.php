{{--
    Gabarit commun des pages légales (mentions, confidentialité, CGU).
    Les textes juridiques ne sont pas encore écrits : on affiche le plan, avec les crochets [..] visibles.
    À faire relire par un juriste avant la mise en ligne.
--}}
<x-site.layout :page="$page">
    <article class="site-conteneur max-w-[820px] pb-16 pt-10 lg:pb-28 lg:pt-[88px]">
        <p class="etiquette text-rouge-texte">Légal</p>
        <h1 class="titre-l mt-[18px]">{{ $title }}</h1>
        <p class="mt-4 rounded-2xl bg-sable/60 px-4 py-3 text-sm leading-5"><strong>Page à compléter.</strong> Le texte définitif sera rédigé et relu par un juriste avant le lancement.</p>
        <div class="mt-10 flex flex-col gap-8">
            @foreach ($sections as $heading => $text)
                <section class="flex flex-col gap-2">
                    <h2 class="titre-m">{{ $heading }}</h2>
                    <p class="text-encre-doux">{!! $text !!}</p>
                </section>
            @endforeach
        </div>
    </article>
</x-site.layout>
