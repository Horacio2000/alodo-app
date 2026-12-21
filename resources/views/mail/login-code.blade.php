{{-- E-mail de connexion (lot 11), au modèle commun des e-mails (components/mail/layout). --}}
<x-mail.layout :message="$message ?? null"
               preheader="Votre code de connexion : {{ $code }}. Valable {{ $ttlMinutes }} minutes."
               raison="Vous recevez cet e-mail car un code de connexion a été demandé pour votre compte Alodo. Si ce n'est pas vous, ignorez-le : personne ne peut se connecter sans ce code.">
    <h1 style="margin:0 0 8px;font-size:22px;line-height:30px;font-weight:bold;color:#1E252C;">Votre code de connexion</h1>
    <p style="margin:0 0 20px;color:#56606A;">Recopiez ce code dans Alodo pour vous connecter.</p>

    {{-- Le code, bien visible --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td align="center" style="background-color:#F3F5F7;border-radius:12px;padding:20px 12px;">
                <span style="font-family:Consolas,'Courier New',monospace;font-size:36px;line-height:40px;font-weight:bold;letter-spacing:10px;color:#1E252C;">{{ $code }}</span>
            </td>
        </tr>
    </table>
    <p style="margin:12px 0 0;font-size:14px;color:#56606A;text-align:center;">Valable {{ $ttlMinutes }} minutes.</p>

    @if ($link)
        <p style="margin:28px 0 12px;">Ou connectez-vous en un clic :</p>
        {{-- Bouton « à l'épreuve des messageries » : un lien dans une case de tableau colorée. --}}
        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td style="background-color:#CC3D2E;border-radius:999px;">
                    <a href="{{ $link }}" style="display:inline-block;padding:14px 28px;font-size:16px;font-weight:bold;color:#FFFFFF;text-decoration:none;border-radius:999px;">Me connecter à Alodo</a>
                </td>
            </tr>
        </table>
    @endif

    {{-- Encadré de sécurité --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:28px;">
        <tr>
            <td style="background-color:#FBECE9;border-radius:12px;padding:14px 16px;font-size:14px;line-height:21px;color:#B9362A;">
                <strong>Ne partagez jamais ce code.</strong> L'équipe Alodo ne vous le demandera jamais, ni par téléphone, ni sur WhatsApp.
            </td>
        </tr>
    </table>
</x-mail.layout>
