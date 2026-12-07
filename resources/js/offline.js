/*
 * Hors ligne (specs section 7 ; NF-05, NF-06).
 *
 * 1. À chaque page ouverte avec du réseau, on garde dans le téléphone (IndexedDB) la liste des
 *    membres du groupe et le montant proposé à chacun : ce sont les « dernières données connues ».
 * 2. Sans réseau, une cotisation est gardée dans une file d'attente, avec un client_uuid unique.
 * 3. Au retour du réseau, la file part vers POST /sync/operations. Le serveur ignore un client_uuid
 *    déjà reçu : envoyer deux fois ne crée jamais deux cotisations.
 *
 * IndexedDB est une petite base de données intégrée au navigateur. Son interface est ancienne
 * (des événements onsuccess / onerror) ; les fonctions ci-dessous la transforment en promesses
 * pour pouvoir écrire « await ».
 */

const DB_NAME = 'alodo';
const fcfa = (n) => new Intl.NumberFormat('fr-FR').format(n).replace(/ | /g, ' ') + ' FCFA';
const escape = (text) => String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

function openDb() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, 1);
        // Première ouverture (ou nouvelle version) : on crée les « tables ».
        request.onupgradeneeded = () => {
            request.result.createObjectStore('snapshots', { keyPath: 'groupId' });
            request.result.createObjectStore('queue', { keyPath: 'client_uuid' });
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function store(name, mode, action) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(name, mode);
        const request = action(tx.objectStore(name));
        tx.oncomplete = () => resolve(request?.result);
        tx.onerror = () => reject(tx.error);
    });
}

const getAll = (name) => store(name, 'readonly', (s) => s.getAll());
const put = (name, value) => store(name, 'readwrite', (s) => s.put(value));
const remove = (name, key) => store(name, 'readwrite', (s) => s.delete(key));
const clear = (name) => store(name, 'readwrite', (s) => s.clear());

function currentUser() {
    // Sur les pages connectées, la balise <meta name="alodo-user"> donne l'identifiant.
    // Sur la page hors ligne, on prend le dernier utilisateur vu avec du réseau.
    const meta = document.querySelector('meta[name="alodo-user"]');
    if (meta?.content) {
        localStorage.setItem('alodo:user', meta.content);
        return meta.content;
    }
    return localStorage.getItem('alodo:user');
}

/** La file d'attente de l'utilisateur actuel seulement (un téléphone peut être partagé). */
async function myQueue() {
    const user = currentUser();
    return (await getAll('queue')).filter((item) => item.userId === user).sort((a, b) => a.recorded_at.localeCompare(b.recorded_at));
}

export async function enqueue(item) {
    await put('queue', { ...item, client_uuid: item.client_uuid || crypto.randomUUID(), userId: currentUser(), recorded_at: new Date().toISOString() });
}

// ---------------------------------------------------------------- 1. Dernières données connues

async function saveSnapshot() {
    const element = document.querySelector('script[data-alodo-snapshot]');
    const user = currentUser();
    if (element && user) {
        await put('snapshots', { ...JSON.parse(element.textContent), userId: user });
    }
}

// ---------------------------------------------------------------- 3. Synchronisation

let syncing = false;

export async function sync() {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    if (syncing || !token || !navigator.onLine) {
        return;
    }
    const queue = (await myQueue()).filter((item) => !item.error);
    if (queue.length === 0) {
        return;
    }

    syncing = true;
    try {
        const response = await fetch('/sync/operations', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ operations: queue.map(({ userId, groupName, memberName, recorded_at, error, ...op }) => op) }),
        });
        if (response.status === 401 || response.status === 419) {
            showBanner(`${queue.length} cotisation(s) en attente : reconnectez-vous pour les envoyer.`);
            return;
        }
        if (!response.ok) {
            return; // erreur du serveur : on réessaiera plus tard, rien n'est perdu
        }

        const { results } = await response.json();
        const sent = [];
        for (const result of results) {
            const item = queue.find((q) => q.client_uuid === result.client_uuid);
            if (result.status === 'refuse') {
                if (item) await put('queue', { ...item, error: result.message });
            } else {
                await remove('queue', result.client_uuid);
                sent.push(result);
            }
        }
        if (sent.length > 0) {
            reportSent(sent);
        }
    } catch {
        // Réseau coupé pendant l'envoi : la file est intacte, on réessaiera au prochain retour du réseau.
    } finally {
        syncing = false;
        await renderQueueBanner();
    }
}

function reportSent(sent) {
    const duplicates = sent.filter((r) => r.duplicate);
    let html = `<strong>${sent.length} cotisation(s) saisie(s) hors ligne envoyée(s).</strong>`;
    if (duplicates.length > 0) {
        html += '<ul class="mt-2 list-inside list-disc text-rouge-texte">' + duplicates.map((d) =>
            `<li>Doublon probable pour ${escape(d.member)} : <a class="underline" href="${escape(d.url)}">vérifier et annuler celle en trop</a></li>`).join('') + '</ul>';
    }
    const box = document.createElement('div');
    box.className = 'mb-4 rounded-2xl bg-vert-clair px-4 py-3 text-vert';
    box.setAttribute('role', 'status');
    box.innerHTML = html;
    document.querySelector('main')?.prepend(box);
}

// ---------------------------------------------------------------- Bandeau « en attente »

function showBanner(html) {
    const banner = document.querySelector('[data-queue-banner]');
    if (!banner) return;
    banner.innerHTML = html;
    banner.classList.toggle('hidden', !html);
}

async function renderQueueBanner() {
    const queue = await myQueue();
    const waiting = queue.filter((item) => !item.error).length;
    const refused = queue.length - waiting;
    const parts = [];
    if (waiting > 0) parts.push(`<strong>${waiting} cotisation(s) en attente d'envoi.</strong> Elles partiront au retour du réseau.`);
    if (refused > 0) parts.push(`<span class="text-rouge-texte">${refused} refusée(s) par le serveur : voir la page hors ligne.</span>`);
    showBanner(parts.join(' '));
    renderQueueList(queue);
}

function renderQueueList(queue) {
    const section = document.querySelector('[data-queue-section]');
    const list = document.querySelector('[data-queue-list]');
    if (!section || !list) return;
    section.classList.toggle('hidden', queue.length === 0);
    list.innerHTML = queue.map((item) => `
        <li class="flex items-center justify-between gap-3 p-4">
            <div>
                <p class="font-semibold">${escape(item.memberName)} · ${fcfa(item.amount_fcfa)}</p>
                <p class="text-sm text-encre-doux">${escape(item.groupName)} · ${escape(item.paid_on.split('-').reverse().join('/'))}</p>
                ${item.error ? `<p class="text-sm text-rouge-texte">Refusée : ${escape(item.error)}</p>` : ''}
            </div>
            <button type="button" class="lien text-sm" data-delete="${escape(item.client_uuid)}">Supprimer</button>
        </li>`).join('');
}

// ---------------------------------------------------------------- 2. Saisie sans réseau

/** Formulaire « Enregistrer une cotisation » : sans réseau, on garde la cotisation au lieu d'échouer. */
function interceptContributionForm() {
    const form = document.querySelector('form[data-offline-form]');
    if (!form) return;
    form.addEventListener('submit', async (event) => {
        if (navigator.onLine) return; // avec du réseau, envoi normal
        event.preventDefault();
        event.stopImmediatePropagation();
        const data = new FormData(form);
        const select = form.querySelector('[name="membership_id"]');
        await enqueue({
            client_uuid: data.get('client_uuid'),
            group_id: Number(form.dataset.groupId),
            groupName: form.dataset.groupName,
            membership_id: Number(data.get('membership_id')),
            memberName: select.options[select.selectedIndex]?.text || '',
            amount_fcfa: Number(data.get('amount_fcfa')),
            method: data.get('method'),
            paid_on: data.get('paid_on'),
        });
        form.querySelector('[name="client_uuid"]').value = crypto.randomUUID();
        await renderQueueBanner();
        showBanner(document.querySelector('[data-queue-banner]').innerHTML + ' Pas de réseau : la cotisation est gardée dans le téléphone.');
    }, true);
}

/** La page /hors-ligne : tout vient d'IndexedDB. */
async function renderOfflinePage() {
    const app = document.getElementById('offline-app');
    if (!app) return;

    const user = currentUser();
    const snapshots = (await getAll('snapshots')).filter((s) => s.userId === user);
    const form = app.querySelector('[data-offline-entry]');
    app.querySelector('[data-empty]').classList.toggle('hidden', snapshots.length > 0);
    form.classList.toggle('hidden', snapshots.length === 0);

    const groupSelect = form.elements.group_id;
    const memberSelect = form.elements.membership_id;
    groupSelect.innerHTML = snapshots.map((s) => `<option value="${s.groupId}">${escape(s.name)}</option>`).join('');
    form.elements.paid_on.value = new Date().toISOString().slice(0, 10);

    const snapshot = () => snapshots.find((s) => String(s.groupId) === groupSelect.value);
    const member = () => snapshot()?.members.find((m) => String(m.id) === memberSelect.value);
    const showMember = () => {
        form.elements.amount_fcfa.value = member()?.suggested ?? '';
        app.querySelector('[data-member-summary]').textContent = member() ? `Dernière situation connue : ${member().summary}` : '';
    };
    const showGroup = () => {
        const s = snapshot();
        memberSelect.innerHTML = (s?.members ?? []).map((m) => `<option value="${m.id}">${escape(m.name)}</option>`).join('');
        app.querySelector('[data-saved-at]').textContent = s ? `Données du ${new Date(s.savedAt).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' })}` : '';
        showMember();
    };
    groupSelect.addEventListener('change', showGroup);
    memberSelect.addEventListener('change', showMember);
    showGroup();

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        await enqueue({
            group_id: snapshot().groupId,
            groupName: snapshot().name,
            membership_id: member().id,
            memberName: member().name,
            amount_fcfa: Number(form.elements.amount_fcfa.value),
            method: form.elements.method.value,
            paid_on: form.elements.paid_on.value,
        });
        await renderQueueBanner();
    });

    const status = () => {
        app.querySelector('[data-back-online]').classList.toggle('hidden', !navigator.onLine);
        document.querySelector('[data-network-status]').textContent = navigator.onLine ? 'En ligne' : 'Hors ligne';
    };
    window.addEventListener('online', status);
    window.addEventListener('offline', status);
    status();
}

// ---------------------------------------------------------------- Démarrage

export async function start() {
    if (!('indexedDB' in window)) return;

    // Personne n'est connecté (page de connexion après une déconnexion, par exemple) : on efface
    // les données des groupes, car le téléphone peut être partagé. La file d'attente reste :
    // ce sont des paiements reçus, on ne doit pas les perdre ; elle repartira à la prochaine connexion.
    if (document.querySelector('meta[name="alodo-user"]')?.content === '') {
        localStorage.removeItem('alodo:user');
        await clear('snapshots');
    }

    document.addEventListener('click', async (event) => {
        const id = event.target.closest('[data-delete]')?.dataset.delete;
        if (id && confirm('Supprimer cette cotisation de la file ? Elle ne sera pas envoyée.')) {
            await remove('queue', id);
            await renderQueueBanner();
        }
    });

    interceptContributionForm();
    await saveSnapshot();
    await renderOfflinePage();
    await renderQueueBanner();
    window.addEventListener('online', sync);
    await sync();
}
