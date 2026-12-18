<?php

namespace App\Notifications\Channels;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * « Canal » de notification Laravel qui envoie une notification push sur le téléphone (PWA, lot 11).
 *
 * Gratuit et illimité : le message passe par le service push du navigateur (Google pour Chrome,
 * Mozilla pour Firefox, Apple pour Safari), sans opérateur téléphonique.
 * Les clés VAPID prouvent au service push que c'est bien Alodo qui envoie.
 */
class WebPushChannel
{
    public static function configured(): bool
    {
        return filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key'));
    }

    public function send(User $notifiable, Notification $notification): void
    {
        $subscriptions = $notifiable->pushSubscriptions()->get();
        if ($subscriptions->isEmpty() || ! self::configured() || ! method_exists($notification, 'toWebPush')) {
            return;
        }

        $webPush = new WebPush(['VAPID' => [
            'subject' => config('services.webpush.subject'),
            'publicKey' => config('services.webpush.public_key'),
            'privateKey' => config('services.webpush.private_key'),
        ]]);

        $payload = json_encode($notification->toWebPush($notifiable), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->public_key,
                'authToken' => $subscription->auth_token,
            ]), $payload);
        }

        foreach ($webPush->flush() as $report) {
            // Téléphone désinstallé, permission retirée… : l'abonnement ne sert plus, on l'efface.
            if ($report->isSubscriptionExpired()) {
                $notifiable->pushSubscriptions()->where('endpoint', $report->getEndpoint())->delete();
            } elseif (! $report->isSuccess()) {
                Log::warning('Notification push non livrée', ['raison' => $report->getReason()]);
            }
        }
    }
}
