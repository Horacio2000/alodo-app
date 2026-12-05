<x-layout title="Ajouter un membre">
    <p class="mb-1 text-sm"><a href="{{ route('groups.show', $group) }}" class="font-medium text-encre-doux hover:text-encre">← {{ $group->name }}</a></p>
    <h1 class="mb-6 text-2xl md:text-[28px]">Ajouter un membre</h1>

    <form method="POST" action="{{ route('members.store', $group) }}" class="space-y-4 carte">
        @csrf
        <x-field name="name" label="Nom" :value="old('name')" required />
        <x-field name="phone" label="Numéro de téléphone" type="tel" :value="old('phone')"
                 hint="10 chiffres, par exemple 01 97 00 00 00" inputmode="tel" required />
        <x-field name="shares" label="Nombre de mains" type="number" :value="old('shares', 1)" min="1" max="10" inputmode="numeric"
                 hint="Un membre à 2 mains cotise 2 fois et reçoit 2 tours." required />
        <x-button class="w-full">Ajouter</x-button>
    </form>
</x-layout>
