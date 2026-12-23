{{--
    Mise en page du site vitrine (Figma : page « Site – toutes les pages »).
    Utilisation : <x-site.layout page="tarifs"> ... </x-site.layout>
    "page" est une clé de App\Support\Site::PAGES : elle donne le titre, la description et l'adresse.

    Différences avec la mise en page de l'application (components/layout.blade.php) :
    - en-tête et pied de page du site, bouton WhatsApp flottant ;
    - pas de service worker ni de file hors ligne : le site est une simple vitrine ;
    - pas de préchargeur (règle de la maquette) : la page s'affiche directement.
--}}
@props(['page', 'fond' => 'bg-white'])
@php
    use App\Support\Site;
    // Le title contient déjà la marque à la fin (docs/seo.md) : on l'affiche tel quel.
    [$path, $title, $description] = Site::PAGES[$page];
    $locale = Site::locale();
    $indexable = Site::indexable($page, $locale);
    $fonReady = Site::indexable($page, 'fon');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ Site::url($page) }}">
    @if ($indexable)
        {{-- Les langues de la page, pour les moteurs de recherche. « x-default » : la page à montrer quand
             aucune langue ne correspond (le français). Le fon n'apparaît qu'une fois la page traduite. --}}
        <link rel="alternate" hreflang="fr" href="{{ Site::url($page, 'fr') }}">
        @if ($fonReady)
            <link rel="alternate" hreflang="fon" href="{{ Site::url($page, 'fon') }}">
        @endif
        <link rel="alternate" hreflang="x-default" href="{{ Site::url($page, 'fr') }}">
    @else
        {{-- Page d'invitation, ou page fon encore en français : Google ne l'affiche pas (docs/seo.md). --}}
        <meta name="robots" content="noindex">
    @endif
    {{-- Aperçu quand on partage le lien sur WhatsApp ou Facebook. --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Alodo">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ Site::url($page) }}">
    <meta property="og:image" content="{{ asset('site/og-image.png') }}">
    <meta property="og:locale" content="fr_BJ">
    @if ($page === 'accueil')
        {{-- Qui est Alodo, et ce que fait l'application. Pas de note ni d'avis inventés. --}}
        <x-site.donnees-structurees :data="array_filter([
            '@type' => 'Organization',
            'name' => 'Alodo',
            'url' => url('/'),
            'logo' => asset('icons/icon-512.png'),
            'contactPoint' => Site::hasWhatsapp() ? ['@type' => 'ContactPoint', 'contactType' => 'customer support', 'url' => Site::whatsapp(), 'availableLanguage' => ['French']] : null,
        ])" />
        <x-site.donnees-structurees :data="[
            '@type' => 'SoftwareApplication',
            'name' => 'Alodo',
            'url' => url('/'),
            'applicationCategory' => 'FinanceApplication',
            'operatingSystem' => 'Web',
            'description' => $description,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'XOF', 'description' => 'Gratuit jusqu\'à 15 membres actifs'],
        ]" />
    @endif
    {{ $head ?? '' }}
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/site.js'])
    @if (config('alodo.site.analytics_src'))
        {{-- Mesure d'audience légère, sans cookie (réglée dans config/alodo.php). --}}
        <script defer src="{{ config('alodo.site.analytics_src') }}" data-domain="{{ config('alodo.site.analytics_domain') }}"></script>
    @endif
</head>
<body class="{{ $fond }} font-sans text-base leading-6 text-encre antialiased">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-encre focus:px-4 focus:py-2 focus:text-white">Aller au contenu</a>

    <x-site.en-tete :page="$page" />

    @if ($locale === 'fon')
        {{-- La structure du site en fon existe ; les textes traduits arrivent plus tard. --}}
        <div class="bg-sable px-5 py-3 text-center text-sm font-semibold text-encre" role="status">
            La version en fon arrive bientôt. En attendant, voici la page en français.
        </div>
    @endif

    <main id="contenu">
        {{ $slot }}
    </main>

    <x-site.pied-de-page />

    {{-- Bouton flottant WhatsApp (Figma : fixe en bas à droite, message déjà écrit). Masqué sans numéro (QA-19). --}}
    @if (Site::hasWhatsapp())
    <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener"
       class="fixed bottom-5 right-5 z-10 flex size-[60px] items-center justify-center rounded-full bg-whatsapp text-encre shadow-[0_6px_9px_rgba(31,38,43,0.22)] transition hover:brightness-95 lg:bottom-8 lg:right-8"
       aria-label="Écrire à Alodo sur WhatsApp">
        <x-site.icone nom="wa" class="size-[30px]" />
    </a>
    @endif
</body>
</html>
