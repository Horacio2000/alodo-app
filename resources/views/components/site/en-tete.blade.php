{{--
    En-tête du site (Figma : « En-tête / Desktop » et « En-tête / Mobile »).
    - Ordinateur : logo, liens (Accueil en premier), langue, « Se connecter », « Créer mon groupe ».
    - Mobile : logo et bouton ☰ seulement ; « Créer mon groupe » est dans le menu plein écran.
--}}
@props(['page'])
@php
    use App\Support\Site;
    $links = [
        ['Accueil', Site::url('accueil'), $page === 'accueil'],
        ['Fonctionnalités', Site::url('accueil', null, 'fonctionnalites'), false],
        ['Tarifs', Site::url('tarifs'), $page === 'tarifs'],
        ['Sécurité', Site::url('securite'), $page === 'securite'],
        ['FAQ', Site::url('faq'), $page === 'faq'],
    ];
    $menuLinks = [...$links, ['Contact', Site::url('contact'), $page === 'contact']];
    $other = Site::locale() === 'fon' ? 'fr' : 'fon';
@endphp
<header class="sticky top-0 z-20 border-b border-bordure bg-white">
    <div class="site-conteneur flex h-16 items-center justify-between lg:h-20">
        <a href="{{ Site::url('accueil') }}" aria-label="Alodo, accueil">
            <x-logo class="h-[27px] w-auto lg:h-8" />
        </a>

        <nav class="hidden items-center gap-9 text-[15px] font-semibold leading-6 lg:flex" aria-label="Navigation principale">
            @foreach ($links as [$label, $href, $current])
                <a href="{{ $href }}" @class(['hover:text-rouge-texte', 'text-rouge-texte' => $current]) @if ($current) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-5 lg:flex">
            {{-- Sélecteur de langue : FR · Fon (le fon arrive plus tard, la structure est prête). --}}
            <a href="{{ Site::url($page, $other) }}" hreflang="{{ $other }}"
               class="flex items-center gap-1.5 rounded-full border border-bordure px-2.5 py-1.5 text-sm font-semibold text-encre-doux hover:border-encre"
               title="{{ $other === 'fon' ? 'Voir le site en fon' : 'Voir le site en français' }}">
                <x-site.icone nom="globe" class="size-4" />
                <span><span @class(['text-encre' => Site::locale() === 'fr'])>FR</span> · <span @class(['text-encre' => Site::locale() === 'fon'])>Fon</span></span>
            </a>
            <a href="{{ route('login') }}" class="text-[15px] leading-6 hover:text-rouge-texte">Se connecter</a>
            <a href="{{ route('register') }}" class="btn btn-primaire btn-compact text-[15px]">Créer mon groupe <x-site.fleche class="size-[18px]" /></a>
        </div>

        <button type="button" class="flex size-12 items-center justify-center rounded-[14px] border-[1.5px] border-bordure lg:hidden"
                aria-controls="menu-mobile" aria-expanded="false" data-menu-ouvrir>
            <span class="sr-only">Ouvrir le menu</span>
            <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
    </div>

    {{-- Menu mobile plein écran (Figma : « Menu mobile ouvert »). Caché tant qu'on n'appuie pas sur ☰. --}}
    <div id="menu-mobile" class="fixed inset-0 z-40 flex flex-col overflow-y-auto bg-white px-5 pb-6 pt-2.5 lg:hidden" hidden role="dialog" aria-modal="true" aria-label="Menu">
        <div class="flex items-center justify-between pb-4">
            <x-logo class="h-[27px] w-auto" />
            <button type="button" class="flex size-12 items-center justify-center rounded-[14px] border-[1.5px] border-bordure" data-menu-fermer>
                <span class="sr-only">Fermer le menu</span>
                <x-site.icone nom="x" class="size-[22px]" />
            </button>
        </div>
        <nav class="pt-2" aria-label="Menu mobile">
            @foreach ($menuLinks as [$label, $href, $current])
                <a href="{{ $href }}" class="flex items-center justify-between border-b border-bordure px-1 py-5 font-display text-[22px] font-medium leading-7 tracking-[-0.2px]" @if ($current) aria-current="page" @endif>
                    {{ $label }} <x-site.icone nom="fleche" class="size-6 text-rouge" />
                </a>
            @endforeach
            <div class="flex items-center justify-between border-b border-bordure px-1 py-[18px]">
                <span class="font-display text-[22px] font-medium leading-7 tracking-[-0.2px]">Langue</span>
                <span class="flex gap-1 rounded-full border-[1.5px] border-bordure p-1 font-semibold">
                    <a href="{{ Site::url($page, 'fr') }}" hreflang="fr" @class(['rounded-full px-4 py-2', 'bg-encre text-white' => Site::locale() === 'fr', 'text-encre-doux' => Site::locale() !== 'fr'])>FR</a>
                    <a href="{{ Site::url($page, 'fon') }}" hreflang="fon" @class(['rounded-full px-4 py-2', 'bg-encre text-white' => Site::locale() === 'fon', 'text-encre-doux' => Site::locale() !== 'fon'])>Fon</a>
                </span>
            </div>
        </nav>
        <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="flex items-center gap-2.5 px-1 pt-5 text-sm text-encre-doux">
            <x-site.icone nom="wa" class="size-5 text-vert" /> Une question ? Écrivez-nous sur WhatsApp
        </a>
        <div class="min-h-8 flex-1"></div>
        <div class="flex flex-col gap-3 min-[385px]:flex-row">
            <a href="{{ route('login') }}" class="btn btn-contour border-[1.5px] px-[22px]">Connexion</a>
            <a href="{{ route('register') }}" class="btn btn-primaire flex-1 gap-1.5 whitespace-nowrap px-[18px]">Créer mon groupe <x-site.fleche /></a>
        </div>
    </div>
</header>
