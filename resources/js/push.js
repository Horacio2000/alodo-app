/*
 * Notifications push (lot 11) : le bouton « Activer les notifications » de la page Notifications.
 *
 * Étapes :
 * 1. le navigateur demande la permission à la personne (fenêtre « Autoriser les notifications ? ») ;
 * 2. il crée un « abonnement push » : une adresse unique pour ce téléphone et deux clés de chiffrement ;
 * 3. on envoie cet abonnement au serveur, qui pourra ensuite envoyer des notifications, gratuitement.
 */

// La clé publique VAPID arrive en texte « base64url » ; le navigateur la veut en octets.
function keyToBytes(base64url) {
    const padding = '='.repeat((4 - (base64url.length % 4)) % 4);
    const base64 = (base64url + padding).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(base64), (c) => c.charCodeAt(0));
}

export function startPush() {
    const button = document.querySelector('[data-push-enable]');
    if (!button) {
        return;
    }
    const status = document.querySelector('[data-push-status]');
    const say = (text) => {
        status.textContent = text;
        status.classList.remove('hidden');
    };

    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        button.disabled = true;
        say("Ce navigateur ne gère pas les notifications. Essayez Chrome, ou installez Alodo sur l'écran d'accueil.");
        return;
    }

    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                say("Notifications refusées. Vous pourrez les autoriser plus tard dans les réglages du navigateur.");
                return;
            }

            const registration = await navigator.serviceWorker.ready;
            const subscription = (await registration.pushManager.getSubscription())
                ?? (await registration.pushManager.subscribe({
                    userVisibleOnly: true, // obligatoire : chaque push affiche une notification visible
                    applicationServerKey: keyToBytes(button.dataset.key),
                }));

            const response = await fetch(button.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(subscription),
            });
            if (!response.ok) {
                throw new Error(String(response.status));
            }
            say('Notifications activées sur ce téléphone.');
        } catch {
            say("L'activation n'a pas marché. Vérifiez votre connexion et réessayez.");
        } finally {
            button.disabled = false;
        }
    });
}
