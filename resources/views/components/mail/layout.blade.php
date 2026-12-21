{{--
    Modèle commun des e-mails d'Alodo : en-tête avec le logo, corps, pied de page.

    Les messageries (Gmail, Outlook…) n'acceptent ni Tailwind ni CSS moderne : on écrit des tableaux
    et des styles « en ligne » (style="..."), la seule méthode qui s'affiche partout.

    Exemple :
    <x-mail.layout :message="$message ?? null" preheader="Votre code : 123456" raison="Vous avez demandé un code.">
        ... contenu ...
    </x-mail.layout>
--}}
@props(['message' => null, 'preheader' => '', 'raison' => null])
@php
    // Le logo est joint à l'e-mail (« embed ») : il s'affiche même sans connexion à notre serveur,
    // et même en local. Sans message (aperçu dans le navigateur), on prend l'adresse publique.
    $logoPath = public_path('images/email/logo.png');
    $logo = $message ? $message->embed($logoPath) : asset('images/email/logo.png');
    $font = "Inter, 'Segoe UI', Roboto, Arial, Helvetica, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="fr" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>Alodo</title>
</head>
<body style="margin:0;padding:0;background-color:#F3F5F7;-webkit-text-size-adjust:100%;">
    {{-- Texte d'aperçu : la ligne grise affichée sous l'objet dans la boîte de réception. Invisible dans l'e-mail. --}}
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#F3F5F7;">{{ $preheader }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F3F5F7;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">

                    {{-- En-tête : bande rouge Alodo, puis le logo --}}
                    <tr>
                        <td style="background-color:#D94535;height:6px;line-height:6px;font-size:0;border-radius:16px 16px 0 0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="background-color:#FFFFFF;padding:28px 32px 20px;border-left:1px solid #E2E6EA;border-right:1px solid #E2E6EA;">
                            <img src="{{ $logo }}" width="113" height="32" alt="alodo" style="display:block;border:0;height:32px;width:113px;font-family:{{ $font }};font-size:24px;font-weight:bold;color:#1E252C;">
                        </td>
                    </tr>

                    {{-- Corps --}}
                    <tr>
                        <td style="background-color:#FFFFFF;padding:8px 32px 32px;border-left:1px solid #E2E6EA;border-right:1px solid #E2E6EA;border-bottom:1px solid #E2E6EA;border-radius:0 0 16px 16px;font-family:{{ $font }};font-size:16px;line-height:24px;color:#1E252C;">
                            {{ $slot }}
                        </td>
                    </tr>

                    {{-- Pied de page --}}
                    <tr>
                        <td align="center" style="padding:24px 24px 0;font-family:{{ $font }};font-size:13px;line-height:20px;color:#56606A;">
                            @if ($raison)
                                <p style="margin:0 0 12px;">{{ $raison }}</p>
                            @endif
                            <p style="margin:0 0 4px;">Alodo, la gestion simple des tontines et associations.</p>
                            <p style="margin:0 0 12px;">Alodo ne détient jamais l'argent des membres.</p>
                            <p style="margin:0;">
                                <a href="{{ url('/') }}" style="color:#B9362A;text-decoration:underline;">{{ parse_url(url('/'), PHP_URL_HOST) }}</a>
                                &nbsp;·&nbsp; © {{ now()->year }} Alodo. Tous droits réservés.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
