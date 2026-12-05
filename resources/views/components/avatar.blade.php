{{-- Photo de profil ronde, ou initiales sur fond sable comme dans la maquette (F-27). --}}
@props(['user', 'size' => 'md'])
@php
    // Tailwind ne voit que les classes écrites en entier dans le code : pas de "size-{$n}".
    $classes = match ($size) {
        'sm' => 'size-8 text-xs',
        'lg' => 'size-16 text-lg',
        default => 'size-10 text-sm',
    };
@endphp
@if ($user->photoUrl())
    <img src="{{ $user->photoUrl() }}" alt="Photo de {{ $user->name }}" class="{{ $classes }} shrink-0 rounded-full object-cover" loading="lazy">
@else
    <span class="{{ $classes }} inline-flex shrink-0 items-center justify-center rounded-full bg-sable font-semibold text-encre" aria-hidden="true">
        {{ $user->initials() }}
    </span>
@endif
