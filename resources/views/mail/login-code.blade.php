{{-- E-mail de connexion (lot 11). Les e-mails n'acceptent pas Tailwind : styles écrits directement. --}}
<!DOCTYPE html>
<html lang="fr">
<body style="margin:0;padding:24px;background:#F4F5F6;font-family:Arial,Helvetica,sans-serif;color:#1E252C;">
    <div style="max-width:480px;margin:0 auto;background:#ffffff;border-radius:16px;padding:28px;">
        <p style="margin:0 0 16px;font-size:20px;font-weight:bold;">Alodo</p>
        <p style="margin:0 0 8px;">Votre code de connexion :</p>
        <p style="margin:0 0 16px;font-size:32px;font-weight:bold;letter-spacing:6px;">{{ $code }}</p>
        @if ($link)
            <p style="margin:0 0 16px;">Ou connectez-vous en un clic :</p>
            <p style="margin:0 0 20px;">
                <a href="{{ $link }}" style="display:inline-block;background:#D94535;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 22px;border-radius:999px;">Me connecter à Alodo</a>
            </p>
        @endif
        <p style="margin:0;color:#5B636B;font-size:14px;">
            Valable {{ $ttlMinutes }} minutes. Ne le partagez avec personne : Alodo ne vous le demandera jamais.
            Si vous n'avez rien demandé, ignorez cet e-mail.
        </p>
    </div>
</body>
</html>
