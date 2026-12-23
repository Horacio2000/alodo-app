{{--
    Mise en page commune à tous les écrans (Figma : « En-tête / Mobile »).
    Utilisation : <x-layout title="Mon titre"> ... </x-layout>
    Le contenu placé entre les balises arrive dans la variable $slot.
--}}
@props(['title' => null, 'indexable' => false])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <title>{{ $title ? $title.' · ' : '' }}Alodo</title>
    {{-- SEO : les écrans de l'application (connexion, espace connecté, hors ligne…) n'ont rien à faire
         dans Google. Seule une page qui le demande (page publique d'une Mutuelle) peut être indexée. --}}
    @unless ($indexable)
        <meta name="robots" content="noindex">
    @endunless
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    {{-- Application installable sur l'écran d'accueil (PWA, NF-05). --}}
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    {{-- Jeton anti-falsification pour l'envoi des cotisations hors ligne (fetch). --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Qui est connecté : le téléphone ne garde et n'envoie que les données de CETTE personne. --}}
    <meta name="alodo-user" content="{{ auth()->id() }}">
    {{ $head ?? '' }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brume font-sans text-base leading-6 text-encre antialiased">
    {{-- QA-13 : au clavier, la 1re touche Tab propose d'aller directement au contenu (sans repasser le menu). --}}
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-encre focus:px-4 focus:py-2 focus:text-white">Aller au contenu</a>
    <header class="border-b border-bordure bg-white">
        <div class="mx-auto flex h-16 max-w-3xl items-center justify-between gap-3 px-4">
            <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" aria-label="Accueil Alodo">
                <x-logo class="h-7 w-auto" />
            </a>
            <nav class="flex items-center gap-3 text-sm sm:gap-4">
                @auth
                    @can('admin')
                        <a href="{{ route('admin.dashboard') }}" class="font-medium text-encre-doux hover:text-encre">Admin</a>
                    @endcan
                    {{-- Lot 11 : la cloche, avec le nombre de notifications non lues. --}}
                    @php($unread = auth()->user()->unreadNotifications()->count())
                    <a href="{{ route('notifications.index') }}" class="relative text-encre-doux hover:text-encre"
                       aria-label="Notifications{{ $unread ? ' ('.$unread.' non lues)' : '' }}">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        @if ($unread)
                            <span class="absolute -right-1.5 -top-1.5 flex min-w-5 items-center justify-center rounded-full bg-rouge px-1 text-[11px] font-semibold leading-5 text-white">{{ min($unread, 9) }}{{ $unread > 9 ? '+' : '' }}</span>
                        @endif
                    </a>
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2" title="Mon profil">
                        <x-avatar :user="auth()->user()" size="sm" />
                        <span class="hidden font-medium sm:inline">{{ auth()->user()->name }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="font-medium text-encre-doux hover:text-encre" aria-label="Déconnexion">
                            {{-- Sur mobile, une icône : la place manque depuis l'ajout de la cloche (lot 11). --}}
                            <svg class="size-6 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                            <span class="hidden sm:inline">Déconnexion</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-contour btn-compact">Connexion</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="contenu" class="mx-auto max-w-3xl px-4 py-6" tabindex="-1">
        @if (session('status'))
            <div class="mb-4 rounded-2xl bg-vert-clair px-4 py-3 font-medium text-vert" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if (session('dev_code'))
            <div class="mb-4 rounded-2xl border border-sable bg-[#FBF7EF] px-4 py-3">
                <strong>Mode développement :</strong> le code est <span class="font-mono text-lg font-semibold">{{ session('dev_code') }}</span>
                (en production, il arrive seulement par WhatsApp ou par e-mail).
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-2xl bg-rouge-clair px-4 py-3 text-rouge-texte" role="alert">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Cotisations saisies hors ligne pas encore envoyées (rempli par resources/js/offline.js). --}}
        <div class="mb-4 hidden rounded-2xl border border-sable bg-[#FBF7EF] px-4 py-3" role="status" data-queue-banner></div>

        {{ $slot }}
    </main>
</body>
</html>
