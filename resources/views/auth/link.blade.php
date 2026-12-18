{{-- Lien magique de l'e-mail (lot 11) : un bouton à presser, pour que les robots des messageries ne l'utilisent pas à votre place. --}}
<x-layout title="Connexion">
    <div class="carte space-y-4 text-center">
        <h1 class="text-2xl md:text-[28px]">Connexion à Alodo</h1>
        <p class="text-encre-doux">Appuyez sur le bouton pour vous connecter sur cet appareil.</p>
        <form method="POST" action="{{ route('login.link.consume') }}">
            @csrf
            <input type="hidden" name="otp" value="{{ $otp }}">
            <input type="hidden" name="token" value="{{ $token }}">
            <x-button class="w-full" loading="Connexion…">Me connecter</x-button>
        </form>
    </div>
</x-layout>
