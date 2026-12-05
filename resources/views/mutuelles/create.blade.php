<x-layout title="Nouvelle Mutuelle">
    <h1 class="mb-6 text-2xl font-bold">Nouvelle Mutuelle</h1>

    <form method="POST" action="{{ route('mutuelles.store') }}" enctype="multipart/form-data" class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        @csrf
        @include('mutuelles._form')
        <x-button>Créer la Mutuelle</x-button>
    </form>
</x-layout>
