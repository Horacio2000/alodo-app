{{-- Notifications (lot 11) : la liste, et l'activation des notifications sur ce téléphone. --}}
<x-layout title="Notifications">
    <h1 class="mb-4 text-2xl md:text-[28px]">Notifications</h1>

    @if ($pushKey)
        <section class="carte mb-5 space-y-3">
            <h2 class="font-semibold">Sur ce téléphone</h2>
            <p class="text-sm text-encre-doux">Recevez les retards du jour et la fin d'abonnement même quand Alodo est fermé. Gratuit, sans SMS.</p>
            <button type="button" class="btn btn-primaire btn-compact w-full" data-push-enable data-key="{{ $pushKey }}"
                    data-url="{{ route('notifications.push.subscribe') }}">Activer les notifications</button>
            <p class="hidden text-sm" role="status" data-push-status></p>
            @if ($pushEnabled)
                <form method="POST" action="{{ route('notifications.push.unsubscribe') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-sm text-encre-doux underline">Désactiver sur tous mes appareils</button>
                </form>
            @endif
        </section>
    @endif

    <ul class="divide-y divide-bordure rounded-2xl border border-bordure bg-white">
        @forelse ($notifications as $notification)
            <li @class(['p-4', 'bg-rouge-clair/40' => $notification->read_at === null])>
                <a href="{{ $notification->data['url'] ?? '#' }}" class="block">
                    <p class="font-semibold">{{ $notification->data['title'] ?? '' }}</p>
                    <p class="text-sm text-encre-doux">{{ $notification->data['body'] ?? '' }}</p>
                    <p class="mt-1 text-xs text-encre-doux">{{ $notification->created_at->format('d/m/Y à H:i') }}</p>
                </a>
            </li>
        @empty
            <li class="p-4 text-encre-doux">Aucune notification pour l'instant.</li>
        @endforelse
    </ul>

    <div class="mt-4">{{ $notifications->links() }}</div>
</x-layout>
