<x-layout title="Modifier {{ $mutuelle->name }}">
    <h1 class="mb-6 text-2xl md:text-[28px]">Modifier la Mutuelle</h1>

    <form method="POST" action="{{ route('mutuelles.update', $mutuelle) }}" enctype="multipart/form-data" class="space-y-4 carte">
        @csrf
        @method('PUT')
        @include('mutuelles._form')
        <x-button>Enregistrer</x-button>
    </form>
</x-layout>
