{{-- Connexion (F-02). Lot 12 : numéro + code PIN à 6 chiffres. Le code reçu reste pour la 1re fois et le PIN oublié. --}}
<x-layout title="Connexion">
    <h1 class="mb-6 text-2xl md:text-[28px]">Se connecter</h1>

    {{-- QA-17 : la session a expiré pendant une saisie. --}}
    @if (session('session_expired'))
        <p class="mb-5 rounded-2xl bg-rouge-clair px-4 py-3 text-rouge-texte" role="alert">
            Votre session a expiré : votre saisie n'a pas été enregistrée. Reconnectez-vous, puis enregistrez-la à nouveau.
        </p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5 carte">
        @csrf
        <x-field name="phone" label="Numéro de téléphone" type="tel" :value="old('phone')"
                 inputmode="tel" autocomplete="tel" required />
        {{-- type="password" : les chiffres sont masqués. inputmode="numeric" : le téléphone affiche le pavé numérique. --}}
        <x-field name="pin" label="Code PIN ({{ config('alodo.pin.length') }} chiffres)" type="password"
                 inputmode="numeric" pattern="[0-9]*" maxlength="{{ config('alodo.pin.length') }}" autocomplete="current-password"
                 class="text-center font-mono text-2xl tracking-[0.5em]" required />
        {{-- F-1 : la règle est écrite ici pour tout le monde, au lieu de compter les essais restants dans l'erreur. --}}
        <p class="text-sm text-encre-doux">Après {{ config('alodo.pin.max_attempts') }} erreurs, le code PIN est bloqué {{ config('alodo.pin.lock_minutes') }} minutes.</p>
        <x-button class="w-full" loading="Connexion…">Se connecter</x-button>
    </form>

    <div class="mt-4 flex flex-col items-center gap-2 text-center">
        <a href="{{ route('login.code', ['oubli' => 1]) }}" class="lien">Code PIN oublié ?</a>
        <p class="text-encre-doux">Première connexion, ou pas encore de code PIN ?
            <a href="{{ route('login.code') }}" class="lien">Recevoir un code</a></p>
        <p>Pas encore de compte ? <a href="{{ route('register') }}" class="lien">S'inscrire</a></p>
    </div>
</x-layout>
