import { focusFirstError } from './focus-error';
import { start as startOffline } from './offline';
import { startPush } from './push';

/*
 * Application installable et hors ligne (NF-05) : on enregistre le service worker (public/sw.js).
 * Il n'existe que sur un site en HTTPS ou sur localhost.
 */
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').then(() => {
        // Une fois par jour avec du réseau, on rafraîchit la page hors ligne gardée en cache.
        const today = new Date().toISOString().slice(0, 10);
        if (navigator.onLine && localStorage.getItem('alodo:shell') !== today) {
            navigator.serviceWorker.ready.then((registration) => registration.active?.postMessage('refresh-offline-shell'));
            localStorage.setItem('alodo:shell', today);
        }
    }).catch(() => {});
}

startOffline();

/*
 * F-5 : la Content-Security-Policy interdit le JavaScript écrit dans le HTML (onchange="…", onsubmit="…").
 * Les deux petits comportements qui en avaient besoin sont ici, déclenchés par un attribut data-.
 */
// <select data-navigate-on-change="/adresse?membre="> : choisir une option ouvre l'adresse + la valeur.
document.querySelectorAll('[data-navigate-on-change]').forEach((select) => {
    select.addEventListener('change', () => {
        window.location = select.dataset.navigateOnChange + encodeURIComponent(select.value);
    });
});
// <form data-confirm="Supprimer… ?"> : demande une confirmation avant d'envoyer.
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    });
});

/*
 * Boutons pendant l'envoi d'un formulaire (maquette, « Le tour » exemple 1).
 *
 * 1. Dès le clic, le bouton ne réagit plus : impossible d'enregistrer deux fois la même cotisation.
 * 2. Si l'attente dépasse 1 seconde (réseau lent), le bouton affiche l'animation « Le tour »
 *    et un texte qui dit ce qui se passe. En dessous d'1 seconde, rien ne clignote.
 *
 * Le texte vient de l'attribut data-loading du bouton, par exemple :
 *   <button class="btn btn-primaire" data-loading="Enregistrement…">Valider</button>
 */
const LOADER =
    '<svg class="alodo-loader alodo-loader--20" viewBox="0 0 100 100" aria-hidden="true">' +
    '<circle cx="50" cy="17" r="14"/><circle cx="78.579" cy="33.5" r="14"/><circle cx="78.579" cy="66.5" r="14"/>' +
    '<circle cx="50" cy="83" r="14"/><circle cx="21.421" cy="66.5" r="14"/><circle cx="21.421" cy="33.5" r="14"/></svg>';

document.addEventListener('submit', (event) => {
    const form = event.target;
    // Un formulaire qui s'ouvre dans un autre onglet (WhatsApp) laisse la page utilisable.
    if (event.defaultPrevented || form.target === '_blank') {
        return;
    }

    const button = event.submitter;
    if (!button || !button.classList.contains('btn')) {
        return;
    }

    if (button.getAttribute('aria-busy') === 'true') {
        event.preventDefault(); // deuxième clic : on ignore
        return;
    }

    button.setAttribute('aria-busy', 'true');
    button.dataset.original = button.innerHTML;

    button.dataset.timer = window.setTimeout(() => {
        // Sur un bouton clair, ronds encre ; sur un bouton rouge ou sombre, ronds blancs.
        const light = button.classList.contains('btn-contour') || button.classList.contains('btn-clair');
        const loader = light ? LOADER : LOADER.replace('alodo-loader ', 'alodo-loader alodo-loader--sombre ');
        button.innerHTML = loader + (button.dataset.loading || 'Envoi en cours…');
    }, 1000);
});

// Retour arrière du navigateur : la page revient de son cache, on remet les boutons à zéro.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('.btn[aria-busy="true"]').forEach((button) => {
        window.clearTimeout(Number(button.dataset.timer));
        button.innerHTML = button.dataset.original;
        button.removeAttribute('aria-busy');
    });
});

startPush();

// QA-12 : le curseur sur le premier champ en erreur.
focusFirstError();
