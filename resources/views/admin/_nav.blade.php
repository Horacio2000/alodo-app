{{-- Onglets de l'administration de la plateforme (F-22). --}}
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Administration">
    @foreach (['admin.dashboard' => 'Indicateurs', 'admin.groups' => 'Groupes', 'admin.users' => 'Comptes', 'admin.messages' => 'Messages'] as $route => $label)
        <a href="{{ route($route) }}" @class(['btn btn-compact', 'btn-sombre' => request()->routeIs($route), 'btn-contour' => ! request()->routeIs($route)])>{{ $label }}</a>
    @endforeach
</nav>
