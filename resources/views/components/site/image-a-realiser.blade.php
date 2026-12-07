{{--
    Emplacement d'une photo pas encore prise (Figma : « Image à réaliser »).
    On montre la description de la photo voulue, pour le photographe. À remplacer par la vraie photo.
--}}
@props(['description'])
<figure {{ $attributes->merge(['class' => 'relative flex flex-col justify-end gap-2.5 overflow-hidden rounded-3xl p-5']) }}
        style="background-image: linear-gradient(150deg, #EFE6D6 14%, #E2CAAE 86%)">
    <x-site.icone nom="silhouette" class="pointer-events-none absolute left-1/2 top-1/2 h-[230px] w-[220px] -translate-x-1/2 -translate-y-[40%] opacity-90" />
    <span class="relative self-start rounded-full bg-white px-3 py-1.5 text-[11px] font-semibold uppercase leading-4 tracking-[1.2px]">Photo à réaliser</span>
    <figcaption class="relative text-sm leading-5">{{ $description }}</figcaption>
</figure>
