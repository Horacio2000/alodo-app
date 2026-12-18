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
                 hint="Pour recevoir votre code de connexion par e-mail si WhatsApp ne marche pas." />
        <x-field name="photo" label="Photo" type="file" accept="image/jpeg,image/png,image/webp"
                 hint="JPG, PNG ou WebP. Elle sera recadrée en carré et allégée automatiquement." />

        <x-button>Enregistrer</x-button>
    </form>
</x-layout>
