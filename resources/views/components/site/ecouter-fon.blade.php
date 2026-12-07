{{--
    « Écouter en fon » (Figma). Les enregistrements audio en fon n'existent pas encore :
    le bouton est visible mais inactif, avec « bientôt », pour ne pas promettre ce qui ne marche pas.
--}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 self-start rounded-full border border-bordure bg-white py-2 pl-3 pr-3.5 text-sm font-semibold text-encre-doux']) }}
      aria-disabled="true" title="Les explications audio en fon arrivent bientôt.">
    <x-site.icone nom="vol" class="size-[18px] text-encre" />
    Écouter en fon <span class="text-xs font-normal">(bientôt)</span>
</span>
