<x-layout title="Modifier {{ $mutuelle->name }}">
    <h1 class="mb-6 text-2xl font-bold">Modifier la Mutuelle</h1>

    <form method="POST" action="{{ route('mutuelles.update', $mutuelle) }}" enctype="multipart/form-data" class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        @csrf
        @method('PUT')
        @include('mutuelles._form')
        <x-button>Enregistrer</x-button>
    </form>
</x-layout>
