<x-layout>
    <section class="space-y-6 py-8 text-center">
        <h1 class="text-3xl font-bold">Gérez vos tontines sans cahier</h1>
        <p class="text-lg text-gray-700">Cotisations, tours et pénalités : tout est calculé, tout le monde voit clair.</p>
        <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-center">
            <a href="{{ route('register') }}" class="inline-flex min-h-12 items-center rounded-lg bg-rouge px-6 font-semibold text-white hover:bg-rouge-fonce">Créer mon compte</a>
            <a href="{{ route('login') }}" class="inline-flex min-h-12 items-center rounded-lg border border-encre px-6 font-semibold">J'ai déjà un compte</a>
        </div>
    </section>
</x-layout>
