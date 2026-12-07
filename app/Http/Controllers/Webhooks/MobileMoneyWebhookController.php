<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reçoit les notifications de paiement de l'agrégateur (lot 9 : FedaPay ; KkiaPay pas encore).
 *
 * Pourquoi un webhook en plus de la page de retour ? Si le président paie puis ferme son navigateur
 * (ou perd le réseau) avant de revenir sur Alodo, la page de retour n'est jamais ouverte.
 * Le webhook, lui, arrive de serveur à serveur.
 *
 * Dans l'ordre :
 * 1. vérifier la signature (sinon n'importe qui pourrait appeler cette adresse) ;
 * 2. retrouver l'abonnement grâce à l'identifiant FedaPay de la transaction ;
 * 3. redemander le statut à FedaPay (on ne croit pas le contenu du message) : c'est confirm() ;
 * 4. confirm() est idempotent : un webhook reçu deux fois ne prolonge pas deux fois.
 */
class MobileMoneyWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, SubscriptionService $subscriptions): JsonResponse
    {
        if ($provider !== 'fedapay') {
            return response()->json(['message' => "Webhook {$provider} pas encore disponible."], 501);
        }

        $gateway = $subscriptions->gateway('fedapay');
        // getContent() = le corps EXACT reçu. La signature est calculée sur ces octets-là.
        if (! $gateway->verifyWebhookSignature($request->getContent(), $request->header('X-FEDAPAY-SIGNATURE'))) {
            return response()->json(['message' => 'Signature invalide.'], 400);
        }

        $transactionId = $gateway->webhookTransactionId($request->json()->all());
        $subscription = $transactionId === null ? null : Subscription::where('provider', 'fedapay')
            ->where('provider_transaction_id', $transactionId)
            ->first();

        // Événement qui ne nous concerne pas (client créé, transaction inconnue…) : on répond 200
        // quand même, sinon FedaPay réessaierait pendant des heures puis désactiverait le webhook.
        if ($subscription === null) {
            return response()->json(['message' => 'Ignoré.']);
        }

        $subscription = $subscriptions->confirm($subscription->reference);

        return response()->json(['message' => 'Reçu.', 'status' => $subscription->status]);
    }
}
