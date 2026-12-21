{{--
    Modèle commun des pages d'erreur (QA-04). Laravel cherche resources/views/errors/{code}.blade.php :
    sans ces fichiers, il affichait ses pages par défaut, en anglais.
    Volontairement simple : pas de base de données ni de session, car une page 500 doit s'afficher
    même quand le serveur va mal.
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Alodo</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-brume font-sans text-base leading-6 text-encre antialiased">
    <header class="border-b border-bordure bg-white">
        <div class="mx-auto flex h-16 max-w-3xl items-center px-4">
            <a href="{{ url('/') }}" aria-label="Accueil d'Alodo"><x-logo class="h-7 w-auto" /></a>
        </div>
    </header>
    <main id="contenu" class="mx-auto max-w-xl px-4 py-12">
        <div class="carte text-center">
            <p class="mb-2 text-sm font-semibold text-encre-doux">Erreur @yield('code')</p>
            <h1 class="mb-3 text-2xl md:text-[28px]">@yield('title')</h1>
            <p class="mb-6 text-encre-doux">@yield('message')</p>
            <div class="flex flex-wrap justify-center gap-3">
                @yield('actions')
            </div>
        </div>
    </main>
</body>
</html>
