<x-layout title="Connexion">
    <h1 class="mb-6 text-2xl md:text-[28px]">Se connecter</h1>

    <form method="POST" action="{{ route('login') }}" class="space-y-4 carte">
        @csrf
        <x-field name="phone" label="Numéro de téléphone" type="tel" :value="old('phone')"
                 hint="Vous recevrez un code par SMS." inputmode="tel" autocomplete="tel" required />
        <x-button class="w-full" loading="Envoi du code…">Recevoir mon code</x-button>
    </form>

    <p class="mt-4 text-center">Pas encore de compte ? <a href="{{ route('register') }}" class="lien">S'inscrire</a></p>
</x-layout>
