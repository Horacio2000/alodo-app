{{-- Page Contact (Figma : « 5 · Contact »). Le formulaire enregistre le message ; l'équipe répond sur WhatsApp. --}}
@php
    use App\Models\ContactMessage;
    use App\Support\Site;
    $store = Site::locale() === 'fon' ? route('site.fon.contact.store') : route('site.contact.store');
@endphp
<x-site.layout page="contact">

    <section class="site-conteneur pb-12 pt-10 lg:pt-[88px]">
        <div class="flex flex-col gap-[18px]">
            <p class="etiquette text-rouge-texte">Contact</p>
            <h1 class="titre-xl max-w-[820px]">Parlons de votre groupe.</h1>
            <p class="texte-l max-w-[720px] text-encre-doux">Une question, un doute, une idée ? Une vraie personne vous répond. La réponse est <a href="{{ Site::url('faq') }}" class="lien">peut-être déjà dans la FAQ</a>.</p>
        </div>
    </section>

    <section class="site-conteneur grid gap-6 pb-16 lg:grid-cols-2 lg:pb-28">
        <div class="flex flex-col gap-4">
            <div class="flex flex-col gap-4 rounded-[28px] bg-whatsapp p-7 lg:p-9">
                <span class="flex size-[52px] items-center justify-center rounded-full bg-encre text-white"><x-site.icone nom="wa" class="size-[25px]" /></span>
                <h2 class="titre-m">Écrire sur WhatsApp</h2>
                <p>Le plus rapide :
                    @if (config('alodo.site.whatsapp'))
                        +{{ config('alodo.site.whatsapp') }}.
                    @else
                        <x-site.en-cours />.
                    @endif
                </p>
                @if (Site::hasWhatsapp())
                    <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="btn btn-sombre w-full px-7">Écrire sur WhatsApp</a>
                @endif
            </div>
            <ul class="rounded-3xl border border-bordure px-7 py-2">
                @foreach ([['call', 'Téléphone', null], ['mail', 'E-mail', null], ['clock', 'Horaires', null], ['pin', 'Ville', 'Cotonou']] as [$icon, $label, $value])
                    <li class="flex items-center gap-3.5 border-b border-bordure py-4 last:border-0">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brume"><x-site.icone :nom="$icon" class="size-[19px]" /></span>
                        <span class="flex flex-col gap-0.5"><span class="text-sm leading-5 text-encre-doux">{{ $label }}</span><span class="font-semibold">@if ($value) {{ $value }} @else <x-site.en-cours /> @endif</span></span>
                    </li>
                @endforeach
            </ul>
        </div>

        <form id="formulaire" method="POST" action="{{ $store }}" class="flex scroll-mt-24 flex-col gap-[18px] rounded-[28px] bg-brume p-7 lg:p-10">
            @csrf
            <h2 class="titre-m">Ou laissez-nous un message</h2>
            <p class="text-encre-doux">4 champs, 1 minute. Nous vous répondons sur WhatsApp.</p>

            @if (session('contact_sent'))
                <p class="rounded-2xl bg-vert-clair px-4 py-3 font-medium text-vert" role="status">Merci ! Votre message est bien arrivé. Nous vous répondons sur WhatsApp.</p>
            @endif
            @if ($errors->any())
                <div id="erreurs-contact" class="rounded-2xl bg-rouge-clair px-4 py-3 text-rouge-texte" role="alert">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex flex-col gap-2">
                <label for="name" class="etiquette-champ">Votre nom</label>
                <input id="name" @error('name') aria-invalid="true" aria-describedby="erreurs-contact" @enderror name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" placeholder="Ex. Afi Houngbo" class="champ min-h-[52px] rounded-[14px] border-[1.5px]">
            </div>
            <div class="flex flex-col gap-2">
                <label for="phone" class="etiquette-champ">Votre numéro WhatsApp</label>
                <input id="phone" @error('phone') aria-invalid="true" aria-describedby="erreurs-contact" @enderror name="phone" type="tel" value="{{ old('phone') }}" required maxlength="30" autocomplete="tel" inputmode="tel" placeholder="Ex. +229 •• •• •• ••" class="champ min-h-[52px] rounded-[14px] border-[1.5px]">
            </div>
            <div class="flex flex-col gap-2">
                <label for="group_size" class="etiquette-champ">Combien de membres dans votre groupe ?</label>
                <select id="group_size" @error('group_size') aria-invalid="true" aria-describedby="erreurs-contact" @enderror name="group_size" required class="champ min-h-[52px] rounded-[14px] border-[1.5px]">
                    <option value="" disabled @selected(! old('group_size'))>Choisir le nombre de membres</option>
                    @foreach (ContactMessage::GROUP_SIZES as $value => $label)
                        <option value="{{ $value }}" @selected(old('group_size') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-2">
                <label for="message" class="etiquette-champ">Votre message</label>
                <textarea id="message" @error('message') aria-invalid="true" aria-describedby="erreurs-contact" @enderror name="message" required maxlength="2000" rows="4" placeholder="Ex. Je gère une tontine de 20 personnes au marché…" class="champ rounded-[14px] border-[1.5px] py-3.5">{{ old('message') }}</textarea>
            </div>
            {{-- Piège à robots : caché aux personnes, les robots le remplissent (voir SiteController::contact). --}}
            <div class="hidden" aria-hidden="true">
                <label for="site_web">Ne pas remplir</label>
                <input id="site_web" name="site_web" tabindex="-1" autocomplete="off">
            </div>
            <button type="submit" class="btn btn-primaire w-full px-7" data-loading="Envoi…">Envoyer <x-site.fleche /></button>
            <p class="text-center text-sm leading-5 text-encre-doux">Vos informations servent seulement à vous répondre.</p>
        </form>
    </section>
</x-site.layout>
