{{--
    Mise en page commune à tous les écrans (Figma : « En-tête / Mobile »).
    Utilisation : <x-layout title="Mon titre"> ... </x-layout>
    Le contenu placé entre les balises arrive dans la variable $slot.
--}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <title>{{ $title ? $title.' · ' : '' }}Alodo</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    {{ $head ?? '' }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brume font-sans text-base leading-6 text-encre antialiased">
    <header class="border-b border-bordure bg-white">
        <div class="mx-auto flex h-16 max-w-3xl items-center justify-between gap-3 px-4">
            <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" aria-label="Accueil Alodo">
                <x-logo class="h-7 w-auto" />
            </a>
            <nav class="flex items-center gap-4 text-sm">
                @auth
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2" title="Mon profil">
                        <x-avatar :user="auth()->user()" size="sm" />
                        <span class="hidden font-medium sm:inline">{{ auth()->user()->name }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="font-medium text-encre-doux hover:text-encre">Déconnexion</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-contour btn-compact">Connexion</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-6">
        @if (session('status'))
            <div class="mb-4 rounded-2xl bg-vert-clair px-4 py-3 font-medium text-vert" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if (session('dev_code'))
            <div class="mb-4 rounded-2xl border border-sable bg-[#FBF7EF] px-4 py-3">
                <strong>Mode développement :</strong> le code est <span class="font-mono text-lg font-semibold">{{ session('dev_code') }}</span>
                (en production, il n'arrive que par SMS).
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

        {{ $slot }}
    </main>
</body>
</html>
