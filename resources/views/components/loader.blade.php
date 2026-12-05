{{-- Animation « Le tour ». Exemple : <x-loader size="64" /> ou <x-loader dark /> sur fond sombre. --}}
@props(['size' => null, 'dark' => false, 'label' => 'Chargement'])
<svg {{ $attributes->class(['alodo-loader', 'alodo-loader--sombre' => $dark, "alodo-loader--{$size}" => $size]) }}
     viewBox="0 0 100 100" role="img" aria-label="{{ $label }}">
    <circle cx="50" cy="17" r="14"/><circle cx="78.579" cy="33.5" r="14"/><circle cx="78.579" cy="66.5" r="14"/>
    <circle cx="50" cy="83" r="14"/><circle cx="21.421" cy="66.5" r="14"/><circle cx="21.421" cy="33.5" r="14"/>
</svg>
