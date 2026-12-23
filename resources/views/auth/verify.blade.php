<x-layout title="Code de connexion">
    <h1 class="mb-2 text-2xl md:text-[28px]">Entrez votre code</h1>
    <p class="mb-6 text-encre-doux">
        @switch($channel)
            @case(\App\Enums\LoginChannel::Email) Envoyé par e-mail à <strong>{{ $email ?? "l'adresse enregistrée dans votre compte" }}</strong>. Vous pouvez aussi cliquer sur le lien de l'e-mail. @break
            @default Envoyé sur WhatsApp au <strong>{{ $phone }}</strong>.
        @endswitch
        Il est valable {{ config('alodo.otp.ttl_minutes') }} minutes.
    </p>

    <form method="POST" action="{{ route('verify.store') }}" class="space-y-4 carte">
        @csrf
        <x-field name="code" label="Code à {{ config('alodo.otp.length') }} chiffres" inputmode="numeric"
                 autocomplete="one-time-code" maxlength="{{ config('alodo.otp.length') }}"
                 class="text-center font-mono text-2xl tracking-[0.5em]" required autofocus />
        <x-button class="w-full" loading="Vérification…">Valider</x-button>
    </form>

    <div class="mt-4 flex flex-col items-center gap-2">
        <form method="POST" action="{{ route('verify.resend') }}">
            @csrf
            <button type="submit" class="min-h-12 lien">Renvoyer un code {{ $channel->byLabel() }}</button>
        </form>

        @if ($others)
            <p class="text-sm text-encre-doux">Rien reçu ? Recevoir le code autrement :</p>
            <div class="flex flex-wrap justify-center gap-2">
                @foreach ($others as $other)
                    <form method="POST" action="{{ route('verify.resend') }}">
                        @csrf
                        <input type="hidden" name="channel" value="{{ $other->value }}">
                        <button type="submit" class="btn btn-contour btn-compact">{{ $other->label() }}</button>
                    </form>
                @endforeach
            </div>
        @endif

        <a href="{{ route('login.code') }}" class="text-encre-doux underline">Changer de numéro</a>
        {{-- F-1 : on ne dit pas si le numéro a un compte, alors on rappelle le chemin pour en créer un. --}}
        <p class="text-encre-doux">Pas encore de compte ? <a href="{{ route('register') }}" class="lien">S'inscrire</a></p>
    </div>
</x-layout>
