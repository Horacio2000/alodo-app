{{--
    Pied de page du site (Figma : « Pied de page / Desktop » et « / Mobile »).
    Les pages « À propos » et « Ambassadeurs » n'existent pas encore :
    leur nom s'affiche avec « bientôt », sans lien, plutôt qu'un lien qui mène à une erreur.
    Facebook et TikTok ne s'affichent que si leur adresse est réglée (config/alodo.php).
--}}
@php
    use App\Support\Site;
    $columns = [
        'Produit' => [['Fonctionnalités', Site::url('accueil', null, 'fonctionnalites')], ['Tarifs', Site::url('tarifs')], ['Sécurité', Site::url('securite')]],
        'Aide' => [['FAQ', Site::url('faq')], ['Guides', Site::url('guides')], ['Contact', Site::url('contact')]],
        'Alodo' => [['À propos', null], ['Ambassadeurs', null]],
        'Légal' => [['Mentions légales', Site::url('mentions-legales')], ['Confidentialité', Site::url('confidentialite')], ['CGU', Site::url('cgu')]],
    ];
    $socials = array_filter([
        ['wa', 'WhatsApp', Site::whatsapp()],
        config('alodo.site.facebook') ? ['fb', 'Facebook', config('alodo.site.facebook')] : null,
        config('alodo.site.tiktok') ? ['tt', 'TikTok', config('alodo.site.tiktok')] : null,
    ]);
@endphp
<footer class="bg-encre text-white">
    <div class="site-conteneur flex flex-col gap-10 pb-10 pt-14 lg:gap-14 lg:pt-[72px]">
        <div class="flex flex-col gap-10 lg:flex-row lg:justify-between">
            <div class="flex flex-col gap-5">
                <x-logo :light="true" class="h-8 w-auto self-start" />
                <p class="font-display text-2xl font-medium leading-8 tracking-[-0.3px]">On cotise, on s'entraide.</p>
                <p class="max-w-[300px] text-sm leading-5 text-white/65">Alodo, le cahier numérique des tontines et associations du Bénin.</p>
                <div class="flex gap-2.5">
                    @foreach ($socials as [$icon, $label, $href])
                        <a href="{{ $href }}" target="_blank" rel="noopener" class="flex size-10 items-center justify-center rounded-full bg-white/10 hover:bg-white/20" aria-label="{{ $label }}">
                            <x-site.icone :nom="$icon" class="size-[18px]" />
                        </a>
                    @endforeach
                </div>
            </div>
            <nav class="grid grid-cols-2 gap-x-6 gap-y-8 sm:grid-cols-4 lg:flex lg:gap-[72px]" aria-label="Pied de page">
                @foreach ($columns as $title => $items)
                    <div class="flex flex-col gap-3.5">
                        <p class="etiquette text-white/60">{{ $title }}</p>
                        @foreach ($items as [$label, $href])
                            @if ($href)
                                <a href="{{ $href }}" class="text-[15px] leading-6 hover:underline">{{ $label }}</a>
                            @else
                                <span class="text-[15px] leading-6 text-white/60">{{ $label }} <span class="text-xs">(bientôt)</span></span>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </nav>
        </div>
        <div class="flex flex-col gap-2 border-t border-white/15 pt-6 text-sm leading-5 text-white/60 lg:flex-row lg:justify-between">
            {{-- L'année se met à jour toute seule chaque 1er janvier. --}}
            <p>© {{ now()->year }} Alodo. Tous droits réservés.</p>
            <p>Alodo ne détient jamais l'argent des membres.</p>
        </div>
    </div>
</footer>
