<x-layout title="Mon profil">
    <h1 class="mb-6 text-2xl font-bold">Mon profil</h1>

    {{-- enctype="multipart/form-data" est obligatoire pour envoyer un fichier (la photo). --}}
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        @csrf
        @method('PUT')

        <div class="flex items-center gap-4">
            <x-avatar :user="$user" size="lg" />
            <div class="text-sm text-gray-700">
                <p>{{ $user->displayPhone() }}</p>
                <p>Votre nom et votre photo apparaissent sur vos Mutuelles.</p>
            </div>
        </div>

        <x-field name="name" label="Nom" :value="old('name', $user->name)" required />
        <x-field name="photo" label="Photo" type="file" accept="image/jpeg,image/png,image/webp"
                 hint="JPG, PNG ou WebP. Elle sera recadrée en carré et allégée automatiquement." />

        <x-button>Enregistrer</x-button>
    </form>
</x-layout>
