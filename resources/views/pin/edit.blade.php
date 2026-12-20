{{-- Lot 12 : choisir ou changer son code PIN à 6 chiffres. --}}
<x-layout title="Code PIN">
    <h1 class="mb-2 text-2xl md:text-[28px]">{{ $user->hasPin() ? 'Changer mon code PIN' : 'Créer mon code PIN' }}</h1>
    <p class="mb-6 text-encre-doux">
        {{ config('alodo.pin.length') }} chiffres, à garder pour vous. Il remplace le code reçu à chaque connexion.
        Évitez 123456, 000000 ou votre date de naissance.
    </p>

    <form method="POST" action="{{ route('pin.update') }}" class="space-y-5 carte">
        @csrf
        @method('PUT')
        @if ($needsCurrent)
            <x-field name="current_pin" label="Code PIN actuel" type="password" inputmode="numeric" pattern="[0-9]*"
                     maxlength="{{ config('alodo.pin.length') }}" autocomplete="current-password"
                     class="text-center font-mono text-2xl tracking-[0.5em]" required />
        @endif
        <x-field name="pin" label="Nouveau code PIN" type="password" inputmode="numeric" pattern="[0-9]*"
                 maxlength="{{ config('alodo.pin.length') }}" autocomplete="new-password"
                 class="text-center font-mono text-2xl tracking-[0.5em]" required />
        <x-field name="pin_confirmation" label="Retapez le code PIN" type="password" inputmode="numeric" pattern="[0-9]*"
                 maxlength="{{ config('alodo.pin.length') }}" autocomplete="new-password"
                 class="text-center font-mono text-2xl tracking-[0.5em]" required />
        <x-button class="w-full" loading="Enregistrement…">Enregistrer mon code PIN</x-button>
    </form>

    @if ($needsCurrent)
        <p class="mt-4 text-center text-sm text-encre-doux">Code actuel oublié ? Déconnectez-vous, puis « Code PIN oublié ? » sur la page de connexion.</p>
    @endif
</x-layout>
