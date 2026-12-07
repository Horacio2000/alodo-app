{{--
    Compteur « Il reste N places sur 30 » de l'offre membre fondateur.
    Règle des textes : on ne l'affiche QUE si le nombre est réel. Tant que SITE_FOUNDER_PLACES_LEFT
    n'est pas rempli dans le .env, rien ne s'affiche.
--}}
@php $left = \App\Support\Site::founderPlacesLeft(); @endphp
@if ($left !== null)
    <span {{ $attributes->merge(['class' => 'rounded-full bg-white px-2.5 py-1 text-sm font-semibold text-rouge-texte']) }}>
        Il reste {{ $left }} places sur {{ config('alodo.site.founder_places_total') }}
    </span>
@endif
