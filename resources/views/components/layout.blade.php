{{--
    Mise en page commune à tous les écrans.
    Utilisation : <x-layout title="Mon titre"> ... </x-layout>
    Le contenu placé entre les balises arrive dans la variable $slot.
--}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}Alodo</title>
    {{ $head ?? '' }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-sable text-encre antialiased">
    <header class="bg-encre text-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="text-xl font-bold tracking-tight">
                alodo<span class="text-rouge">.</span>
            </a>
            <nav class="flex items-center gap-4 text-sm">
                @auth
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2">
                        <x-avatar :user="auth()->user()" size="sm" />
                        <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="underline-offset-2 hover:underline">Déconnexion</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:underline">Connexion</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-6">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-900" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if (session('dev_code'))
            <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-amber-900">
                <strong>Mode développement :</strong> le code est <span class="font-mono text-lg">{{ session('dev_code') }}</span>
                (en production, il n'arrive que par SMS).
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-900" role="alert">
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
