{{--
    Une question de FAQ (Figma : « Question (accordéon) »), ouverte ou fermée.
    <x-site.question question="Faut-il installer une application ?" :ouvert="true">Non. …</x-site.question>
--}}
@props(['question', 'ouvert' => false])
<details class="question" @if ($ouvert) open @endif>
    <summary>
        <span class="flex-1">{{ $question }}</span>
        <span class="signe">
            <x-site.icone nom="plus" class="plus size-[18px]" />
            <x-site.icone nom="minus" class="moins size-[18px]" />
        </span>
    </summary>
    <p>{{ $slot }}</p>
</details>
