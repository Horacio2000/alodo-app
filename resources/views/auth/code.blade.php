{{-- Lot 12 : recevoir un code par WhatsApp ou e-mail, pour la première connexion ou un code PIN oublié. --}}
<x-layout title="{{ $forgot ? 'Code PIN oublié' : 'Recevoir un code' }}">
    <h1 class="mb-2 text-2xl md:text-[28px]">{{ $forgot ? 'Code PIN oublié' : 'Recevoir un code' }}</h1>
    <p class="mb-6 text-encre-doux">
        @if ($forgot)
            Pas de souci : recevez un code pour vous connecter, puis choisissez un nouveau code PIN.
        @else
            Recevez un code pour vous connecter. Ensuite, vous choisirez votre code PIN pour les fois suivantes.
        @endif
    </p>

    <form method="POST" action="{{ route('login.code') }}" class="space-y-5 carte">
        @csrf
        @if ($forgot)
            <input type="hidden" name="oubli" value="1">
        @endif
        <x-field name="phone" label="Numéro de téléphone" type="tel" :value="old('phone')"
                 inputmode="tel" autocomplete="tel" required />
        <x-channel-choice :channels="$channels" :default="$default" />
        <x-button class="w-full" loading="Envoi du code…">Recevoir mon code</x-button>
    </form>

    <p class="mt-4 text-center"><a href="{{ route('login') }}" class="lien">Revenir à la connexion avec le code PIN</a></p>
</x-layout>
