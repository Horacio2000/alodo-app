<x-layout title="Inscription">
    <h1 class="mb-2 text-2xl md:text-[28px]">Créer mon compte</h1>
    <p class="mb-6 text-encre-doux">Vous recevrez un code sur WhatsApp ou par e-mail, puis vous choisirez votre code PIN à 6 chiffres.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-5 carte">
        @csrf
        <x-field name="name" label="Votre nom" :value="old('name')" autocomplete="name" required />
        <x-field name="phone" label="Numéro de téléphone" type="tel" :value="old('phone')"
                 hint="10 chiffres, par exemple 01 97 00 00 00" inputmode="tel" autocomplete="tel" required />
        <x-field name="email" label="Adresse e-mail (facultatif)" type="email" :value="old('email')" autocomplete="email"
                 hint="Utile pour recevoir le code par e-mail si WhatsApp ne marche pas." />
        <x-channel-choice :channels="$channels" :default="$default" />
        <x-button class="w-full" loading="Envoi du code…">Recevoir mon code</x-button>
    </form>

    <p class="mt-4 text-center">Déjà inscrit ? <a href="{{ route('login') }}" class="lien">Se connecter</a></p>
</x-layout>
