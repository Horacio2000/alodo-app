{{--
    Un champ de formulaire avec son libellé et son message d'erreur.
    Exemple : <x-field name="name" label="Votre nom" :value="old('name')" required />
--}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
<div class="space-y-1">
    <label for="{{ $name }}" class="block font-medium">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'file') value="{{ $value }}" @endif
        {{ $attributes->merge(['class' => 'block min-h-12 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-rouge focus:ring-rouge']) }}
        @error($name) aria-invalid="true" @enderror
    >
    @if ($hint)
        <p class="text-sm text-gray-600">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
