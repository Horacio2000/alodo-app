<x-layout title="Connexion">
    <h1 class="mb-6 text-2xl font-bold">Se connecter</h1>

    <form method="POST" action="{{ route('login') }}" class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        @csrf
        <x-field name="phone" label="Numéro de téléphone" type="tel" :value="old('phone')"
                 hint="Vous recevrez un code par SMS." inputmode="tel" autocomplete="tel" required />
        <x-button class="w-full">Recevoir mon code</x-button>
    </form>

    <p class="mt-4 text-center">Pas encore de compte ? <a href="{{ route('register') }}" class="font-semibold text-rouge underline">S'inscrire</a></p>
</x-layout>
