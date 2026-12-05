<x-layout title="Code de connexion">
    <h1 class="mb-2 text-2xl font-bold">Entrez votre code</h1>
    <p class="mb-6 text-gray-700">Envoyé par SMS au <strong>{{ $phone }}</strong>. Il est valable {{ config('alodo.otp.ttl_minutes') }} minutes.</p>

    <form method="POST" action="{{ route('verify.store') }}" class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        @csrf
        <x-field name="code" label="Code à {{ config('alodo.otp.length') }} chiffres" inputmode="numeric"
                 autocomplete="one-time-code" maxlength="{{ config('alodo.otp.length') }}"
                 class="text-center font-mono text-2xl tracking-[0.5em]" required autofocus />
        <x-button class="w-full">Valider</x-button>
    </form>

    <div class="mt-4 flex flex-col items-center gap-2">
        <form method="POST" action="{{ route('verify.resend') }}">
            @csrf
            <button type="submit" class="min-h-12 font-semibold text-rouge underline">Renvoyer un code</button>
        </form>
        <a href="{{ route('login') }}" class="text-gray-700 underline">Changer de numéro</a>
    </div>
</x-layout>
