{{-- Étiquette rouge + grand titre d'une section (Figma : « Commun/Étiquette » + « Desktop/Titre L »). --}}
@props(['etiquette', 'titre', 'clair' => false])
<div {{ $attributes->merge(['class' => 'flex flex-col gap-[18px]']) }}>
    <p @class(['etiquette', 'text-rouge-texte' => ! $clair, 'text-white/60' => $clair])>{{ $etiquette }}</p>
    <h2 @class(['titre-l max-w-[820px]', 'text-white' => $clair])>{{ $titre }}</h2>
    {{ $slot }}
</div>
