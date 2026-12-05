{{--
    Logo Alodo (pack logo, version horizontale). Écrit directement en SVG dans la page :
    aucune image à télécharger. $light = true pour la version blanche sur fond sombre.
--}}
@props(['light' => false])
@php($ink = $light ? '#FFFFFF' : '#1E252C')
<svg {{ $attributes->merge(['class' => 'h-8 w-auto']) }} viewBox="0 -4 281.851 80" role="img" aria-label="Alodo" xmlns="http://www.w3.org/2000/svg">
    <g transform="scale(0.808511) translate(-7.42116 -3)">
        <circle cx="50" cy="17" r="14" fill="#D94535"/>
        <circle cx="78.579" cy="33.5" r="14" fill="{{ $ink }}"/>
        <circle cx="78.579" cy="66.5" r="14" fill="{{ $ink }}"/>
        <circle cx="50" cy="83" r="14" fill="{{ $ink }}"/>
        <circle cx="21.421" cy="66.5" r="14" fill="{{ $ink }}"/>
        <circle cx="21.421" cy="33.5" r="14" fill="{{ $ink }}"/>
    </g>
    <g transform="translate(92.8509 -4)" fill="none" stroke="{{ $ink }}" stroke-width="9" stroke-linecap="round">
        <circle cx="20" cy="42" r="15.5"/><path d="M35.5 26.5V57.5"/><path d="M50.5 4.5V57.5"/>
        <circle cx="81" cy="42" r="15.5"/><circle cx="125" cy="42" r="15.5"/><path d="M140.5 4.5V57.5"/>
        <circle cx="169" cy="42" r="15.5"/>
    </g>
</svg>
