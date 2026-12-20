<x-layout title="Mon profil">
    <h1 class="mb-6 text-2xl md:text-[28px]">Mon profil</h1>

    {{-- enctype="multipart/form-data" est obligatoire pour envoyer un fichier (la photo). --}}
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4 carte">
        @csrf
        @method('PUT')

        <div class="flex items-center gap-4">
            <x-avatar :user="$user" size="lg" />
            <div class="text-sm text-encre-doux">
                <p>{{ $user->displayPhone() }}</p>
                <p>Votre nom et votre photo apparaissent sur vos Mutuelles.</p>
            </div>
        </div>

        <x-field name="name" label="Nom" :value="old('name', $user->name)" required />
        <x-field name="email" label="Adresse e-mail (facultatif)" type="email" :value="old('email', $user->email)" autocomplete="email"
                 hint="Pour recevoir un code par e-mail si vous oubliez votre code PIN et que WhatsApp ne marche pas." />
        <x-field name="photo" label="Photo" type="file" accept="image/jpeg,image/png,image/webp"
                 hint="JPG, PNG ou WebP. Elle sera recadrée en carré et allégée automatiquement." />

        <x-button>Enregistrer</x-button>
    </form>

    {{-- Lot 12 : le code PIN de connexion. --}}
    <section class="carte mt-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold">Code PIN</h2>
            <p class="text-sm text-encre-doux">
                @if ($user->hasPin())
                    Choisi le {{ $user->pin_set_at?->format('d/m/Y') }}. Il sert à vous connecter avec votre numéro.
                @else
                    Pas encore de code PIN : créez-le pour vous connecter sans attendre de code.
                @endif
            </p>
        </div>
        <a href="{{ route('pin.edit') }}" class="btn btn-contour btn-compact">{{ $user->hasPin() ? 'Changer' : 'Créer' }}</a>
    </section>
</x-layout>
