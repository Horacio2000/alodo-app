<x-layout title="Inscription">
    <h1 class="mb-2 text-2xl font-bold">Créer mon compte</h1>
    <p class="mb-6 text-gray-700">Pas de mot de passe : vous recevrez un code par SMS.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        @csrf
        <x-field name="name" label="Votre nom" :value="old('name')" autocomplete="name" required />
        <x-field name="phone" label="Numéro de téléphone" type="tel" :value="old('phone')"
                 hint="10 chiffres, par exemple 01 97 00 00 00" inputmode="tel" autocomplete="tel" required />
        <x-button class="w-full">Recevoir mon code</x-button>
    </form>

    <p class="mt-4 text-center">Déjà inscrit ? <a href="{{ route('login') }}" class="font-semibold text-rouge underline">Se connecter</a></p>
</x-layout>
