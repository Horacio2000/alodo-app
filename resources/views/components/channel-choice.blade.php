{{--
    Choix du moyen de recevoir le code (lot 11) : WhatsApp ou e-mail (le SMS a été retiré au lot 12).
    Exemple : <x-channel-choice :channels="$channels" :default="$default" />
--}}
@props(['channels', 'default'])
<fieldset class="space-y-2">
    <legend class="etiquette-champ mb-2">Recevoir mon code par</legend>
    @foreach ($channels as $channel)
        <label class="flex cursor-pointer gap-3 rounded-xl border border-bordure bg-white p-4 has-[:checked]:border-rouge has-[:checked]:bg-rouge-clair">
            <input type="radio" name="channel" value="{{ $channel->value }}" class="mt-1 accent-rouge"
                   @checked(old('channel', $default->value) === $channel->value) data-channel>
            <span>
                <span class="block font-semibold">{{ $channel->label() }}</span>
                <span class="block text-sm text-encre-doux">{{ $channel->hint() }}</span>
            </span>
        </label>
    @endforeach
    @error('channel')
        <p class="text-sm text-rouge-texte">{{ $message }}</p>
    @enderror
</fieldset>
