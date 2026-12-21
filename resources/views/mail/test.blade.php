{{-- E-mail de test (php artisan alodo:test-email). --}}
<x-mail.layout :message="$message ?? null" preheader="La configuration e-mail d'Alodo fonctionne."
               raison="Vous recevez cet e-mail car quelqu'un a lancé un test d'envoi depuis le serveur d'Alodo.">
    <h1 style="margin:0 0 8px;font-size:22px;line-height:30px;font-weight:bold;color:#1E252C;">Tout fonctionne</h1>
    <p style="margin:0 0 16px;">Bonjour,</p>
    <p style="margin:0 0 16px;">Ce message confirme qu'Alodo peut envoyer des e-mails. Les codes de connexion arriveront avec cette présentation.</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td style="background-color:#E4EFEA;border-radius:12px;padding:14px 16px;font-size:14px;line-height:21px;color:#1F6B52;">
                <strong>Configuration e-mail validée.</strong> Expéditeur : {{ config('mail.from.address') }}
            </td>
        </tr>
    </table>
    <p style="margin:24px 0 0;">L'équipe Alodo</p>
</x-mail.layout>
