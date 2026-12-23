<?php

namespace App\Http\Controllers;

use App\Notifications\Channels\WebPushChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Notifications dans l'app (la cloche) et abonnement aux notifications push du téléphone (lot 11).
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->paginate(30);

        // Ouvrir la page = tout lire : la pastille rouge de la cloche disparaît.
        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('notifications.index', [
            'notifications' => $notifications,
            'pushKey' => WebPushChannel::configured() ? config('services.webpush.public_key') : null,
            'pushEnabled' => $user->pushSubscriptions()->exists(),
        ]);
    }

    /** Le navigateur nous confie son « abonnement push » (appelé en JavaScript, voir resources/js/app.js). */
    public function subscribe(Request $request): Response
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:500', function (string $attribute, mixed $value, \Closure $fail) {
                if (! self::isKnownPushService((string) $value)) {
                    $fail('Ce service de notification n\'est pas reconnu.');
                }
            }],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);

        // updateOrCreate : un même téléphone qui se réabonne ne crée pas de doublon.
        $request->user()->pushSubscriptions()->updateOrCreate(
            ['endpoint' => $data['endpoint']],
            ['public_key' => $data['keys']['p256dh'], 'auth_token' => $data['keys']['auth']],
        );

        return response()->noContent();
    }

    public function unsubscribe(Request $request): RedirectResponse
    {
        $request->user()->pushSubscriptions()->delete();

        return back()->with('status', 'Notifications désactivées sur vos appareils.');
    }

    /**
     * F-3 : le serveur va lui-même envoyer une requête à cette adresse. Sans liste, un utilisateur pourrait
     * lui faire appeler une adresse interne (le serveur lui-même, un service privé…).
     * « .notify.windows.com » accepte les sous-domaines ; « fcm.googleapis.com » exige le nom exact.
     */
    public static function isKnownPushService(string $endpoint): bool
    {
        $host = strtolower((string) parse_url($endpoint, PHP_URL_HOST));

        foreach (config('services.webpush.allowed_hosts', []) as $allowed) {
            if (str_starts_with($allowed, '.') ? str_ends_with($host, $allowed) : $host === $allowed) {
                return true;
            }
        }

        return false;
    }
}
