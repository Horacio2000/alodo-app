/*
 * Service worker d'Alodo (specs, section 7 ; NF-05).
 *
 * Un service worker est un petit script que le navigateur garde en arrière-plan.
 * Il se place entre la page et le réseau : chaque requête passe par lui (événement "fetch"),
 * et il décide de répondre avec le réseau ou avec ce qu'il a gardé en cache.
 *
 * Nos règles :
 * - pages (navigation) : « réseau d'abord ». Sans réseau, on affiche la page /hors-ligne,
 *   qui lit les dernières données connues dans IndexedDB et permet d'encaisser.
 * - fichiers statiques (CSS, JS, polices, icônes) : « cache d'abord ». Leur nom contient
 *   une empreinte (app-BDItWYMn.css) : un fichier modifié a un autre nom, donc pas de risque
 *   de servir une vieille version.
 * - on ne met JAMAIS en cache une page avec des données personnelles : seule /hors-ligne,
 *   qui est la même pour tout le monde, est gardée.
 *
 * Changer VERSION force le navigateur à installer ce fichier à nouveau et à vider l'ancien cache.
 */
const VERSION = 'alodo-v3';
const OFFLINE_URL = '/hors-ligne';
const STATIC = /^\/(build|icons|fonts)\/|^\/(favicon\.svg|favicon\.ico|manifest\.webmanifest)$/;

// Met en cache la page hors ligne ET les fichiers CSS/JS qu'elle utilise.
async function cacheOfflineShell() {
    const cache = await caches.open(VERSION);
    const response = await fetch(OFFLINE_URL, { cache: 'no-store' });
    if (!response.ok) {
        return;
    }
    const html = await response.clone().text();
    await cache.put(OFFLINE_URL, response);
    // Les adresses peuvent être complètes (http://site/build/...) : on ne garde que le chemin.
    const assets = [...html.matchAll(/(?:href|src)="(?:https?:\/\/[^/"]+)?(\/build\/[^"]+)"/g)].map((m) => m[1]);
    await cache.addAll([...new Set([...assets, '/icons/icon-192.png', '/favicon.svg'])]);
}

self.addEventListener('install', (event) => {
    event.waitUntil(cacheOfflineShell().then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== VERSION).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

// La page demande de rafraîchir la page hors ligne (nouvelle version des fichiers après un déploiement).
self.addEventListener('message', (event) => {
    if (event.data === 'refresh-offline-shell') {
        event.waitUntil(cacheOfflineShell().catch(() => {}));
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    // On ne touche qu'aux lectures (GET) de notre propre site.
    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => (await caches.match(OFFLINE_URL)) || Response.error()),
        );
        return;
    }

    if (STATIC.test(url.pathname)) {
        event.respondWith(
            caches.match(request).then((cached) => cached || fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(VERSION).then((cache) => cache.put(request, copy));
                }
                return response;
            })),
        );
    }
});

/*
 * Lot 11 : notifications push. Le serveur envoie {title, body, url} (voir app/Notifications) ;
 * le service worker l'affiche, même si Alodo est fermé.
 */
self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch {
        data = { body: event.data ? event.data.text() : '' };
    }

    event.waitUntil(self.registration.showNotification(data.title || 'Alodo', {
        body: data.body || '',
        icon: '/icons/icon-192.png',
        badge: '/icons/icon-192.png',
        data: { url: data.url || '/tableau-de-bord' },
    }));
});

// Appui sur la notification : on ouvre (ou on remet devant) Alodo sur la bonne page.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || '/tableau-de-bord', self.location.origin);
    // Sécurité : on n'ouvre que des pages de notre propre site.
    const url = target.origin === self.location.origin ? target.href : self.location.origin + '/tableau-de-bord';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
            const open = windows.find((w) => w.url === url);
            return open ? open.focus() : self.clients.openWindow(url);
        }),
    );
});
