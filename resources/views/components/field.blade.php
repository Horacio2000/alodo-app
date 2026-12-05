{{--
    Champ de formulaire (Figma : « Champ de formulaire », type Texte).
    Exemple : <x-field name="name" label="Votre nom" :value="old('name')" placeholder="Ex. Afi Houngbo" required />
--}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
<div class="space-y-2">
    <label for="{{ $attributes->get('id', $name) }}" class="etiquette-champ">{{ $label }}</label>
    <input
        id="{{ $attributes->get('id', $name) }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'file') value="{{ $value }}" @endif
        {{ $attributes->except('id')->class([
            'champ',
            'py-3 file:mr-3 file:rounded-full file:border-0 file:bg-brume file:px-4 file:py-2 file:font-semibold' => $type === 'file',
            'border-rouge-texte' => $errors->has($name),
        ]) }}
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-erreur" @enderror
    >
    @if ($hint)
        <p class="text-sm text-encre-doux">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-erreur" class="text-sm text-rouge-texte">{{ $message }}</p>
    @enderror
</div>
