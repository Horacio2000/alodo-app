{{--
    Appel final, sur fond rouge, en bas de chaque page (règle validée par Horacio).
    "bouton" : texte du bouton blanc (par défaut, le bouton principal unique du site).
--}}
@props(['bouton' => 'Créer mon groupe gratuitement'])
<section class="bg-rouge px-5 py-16 text-center text-white lg:py-28">
    <div class="mx-auto flex max-w-[1200px] flex-col items-center gap-6">
        <x-site.icone nom="motif-final" class="size-16 lg:size-20" />
        {{-- SEO : ce bandeau se répète sur chaque page, ce n'est pas un titre de section : un <p>, même style. --}}
        <p class="titre-xl">On cotise, on s'entraide.</p>
        <p class="texte-l text-white">Laissez les calculs à Alodo. Gardez le temps pour votre groupe.</p>
        <div class="pt-2">
            <a href="{{ route('register') }}" class="btn btn-clair px-7">{{ $bouton }} <x-site.fleche /></a>
        </div>
        <a href="{{ \App\Support\Site::whatsapp() }}" target="_blank" rel="noopener" class="font-semibold underline underline-offset-2">Une question ? Parlez à quelqu'un sur WhatsApp</a>
        <p class="text-sm leading-5 text-white">Gratuit jusqu'à 15 membres · Sans engagement · Reçus WhatsApp</p>
    </div>
</section>
