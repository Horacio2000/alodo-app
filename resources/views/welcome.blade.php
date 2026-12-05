<x-layout>
    <section class="space-y-6 py-10 text-center">
        <x-logo class="mx-auto h-12 w-auto" />
        <h1 class="text-3xl md:text-4xl">Gérez vos tontines sans cahier</h1>
        <p class="text-lg text-encre-doux">Cotisations, tours et pénalités : tout est calculé, tout le monde voit clair.</p>
        <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-center">
            <a href="{{ route('register') }}" class="btn btn-primaire">Créer mon compte <x-arrow /></a>
            <a href="{{ route('login') }}" class="btn btn-contour">J'ai déjà un compte</a>
        </div>
    </section>
</x-layout>
