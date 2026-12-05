{{-- Bouton principal : 48 px de haut minimum pour les doigts (NF-15). --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-12 items-center justify-center rounded-lg bg-rouge px-5 font-semibold text-white hover:bg-rouge-fonce focus:outline-none focus:ring-2 focus:ring-rouge focus:ring-offset-2']) }}>
    {{ $slot }}
</button>
