{{--
    Page hors ligne (NF-05, NF-06). Le service worker l'affiche quand le réseau manque.
    Elle ne contient AUCUNE donnée : tout ce qu'on voit vient du téléphone (IndexedDB),
    rempli par resources/js/offline.js lors des dernières visites connectées.
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <title>Hors ligne · Alodo</title>
    {{-- SEO : page technique de l'application, sans intérêt dans Google. --}}
    <meta name="robots" content="noindex">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="manifest" href="/manifest.webmanifest">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brume font-sans text-base leading-6 text-encre antialiased">
    <header class="border-b border-bordure bg-white">
        <div class="mx-auto flex h-16 max-w-3xl items-center justify-between gap-3 px-4">
            <x-logo class="h-7 w-auto" />
            <span class="pastille pastille-neutre" data-network-status>Hors ligne</span>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-6" id="offline-app">
        <div class="mb-4 hidden rounded-2xl bg-vert-clair px-4 py-3 font-medium text-vert" role="status" data-back-online>
            Le réseau est revenu. <a href="/tableau-de-bord" class="underline">Ouvrir Alodo</a> pour envoyer les cotisations en attente.
        </div>

        <h1 class="mb-2 text-2xl md:text-[28px]">Encaisser sans réseau</h1>
        <p class="mb-5 text-encre-doux">
            Les cotisations saisies ici restent dans ce téléphone et partent toutes seules au retour du réseau.
        </p>

        <div class="mb-5 hidden rounded-2xl border border-sable bg-[#FBF7EF] px-4 py-3" data-queue-banner></div>

        {{-- Rempli par le JavaScript. Sans données enregistrées, on explique quoi faire. --}}
        <p class="carte hidden p-4" data-empty>
            Aucune donnée sur ce téléphone. Ouvrez une fois votre groupe avec du réseau : Alodo gardera la liste
            des membres pour pouvoir encaisser hors ligne.
        </p>

        <form class="carte hidden space-y-4" data-offline-entry>
            <div class="space-y-2">
                <label for="hl-groupe" class="etiquette-champ">Groupe</label>
                <select id="hl-groupe" name="group_id" class="champ" required></select>
                <p class="text-sm text-encre-doux" data-saved-at></p>
            </div>
            <div class="space-y-2">
                <label for="hl-membre" class="etiquette-champ">Membre</label>
                <select id="hl-membre" name="membership_id" class="champ" required></select>
                <p class="text-sm text-encre-doux" data-member-summary></p>
            </div>
            <div class="space-y-2">
                <label for="hl-montant" class="etiquette-champ">Montant (FCFA)</label>
                <input id="hl-montant" name="amount_fcfa" type="number" min="1" step="1" inputmode="numeric" class="champ text-2xl font-semibold" required>
            </div>
            <fieldset class="space-y-2">
                <legend class="etiquette-champ">Moyen de paiement</legend>
                <div class="flex gap-3">
                    @foreach (\App\Enums\PaymentMethod::cases() as $method)
                        <label class="flex min-h-14 flex-1 items-center justify-center gap-2 rounded-xl border border-bordure bg-white has-[:checked]:border-rouge has-[:checked]:bg-rouge-clair">
                            <input type="radio" name="method" value="{{ $method->value }}" @checked($loop->first)>
                            {{ $method->label() }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="space-y-2">
                <label for="hl-date" class="etiquette-champ">Date du paiement</label>
                <input id="hl-date" name="paid_on" type="date" class="champ" required>
            </div>
            <button type="submit" class="btn btn-primaire w-full">Garder pour l'envoi</button>
        </form>

        <section class="mt-6 hidden" data-queue-section>
            <h2 class="mb-3 text-xl">En attente d'envoi</h2>
            <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white" data-queue-list></ul>
        </section>
    </main>
</body>
</html>
