{{--
    Bouton de la maquette (Figma : composant « Bouton »).
    <x-button>Valider</x-button>                           primaire rouge avec flèche
    <x-button variant="sombre" size="compact">…</x-button>
    <x-button :arrow="false" loading="Enregistrement…">…</x-button>
    "loading" : texte affiché si l'envoi dure plus d'1 seconde (voir resources/js/app.js).
--}}
@props(['variant' => 'primaire', 'size' => 'grand', 'arrow' => true, 'loading' => null])
<button {{ $attributes->merge(['type' => 'submit'])->class(['btn', "btn-{$variant}", 'btn-compact' => $size === 'compact']) }}
        @if ($loading) data-loading="{{ $loading }}" @endif>
    {{ $slot }}
    @if ($arrow)
        <x-arrow />
    @endif
</button>
