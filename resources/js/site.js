import { focusFirstError } from './focus-error';
/*
 * JavaScript du site vitrine : très petit, et le site marche aussi sans lui.
 * Pas de service worker ici : le site vitrine n'a pas besoin de marcher hors ligne,
 * seule l'application en a besoin (resources/js/app.js).
 */

/* 1. Menu mobile plein écran (Figma : « Menu mobile ouvert »), ouvert par le bouton ☰. */
const menu = document.getElementById('menu-mobile');
const openButton = document.querySelector('[data-menu-ouvrir]');

function setMenu(open) {
    if (!menu || !openButton) {
        return;
    }
    menu.hidden = !open;
    openButton.setAttribute('aria-expanded', String(open));
    // On empêche la page de défiler derrière le menu ouvert.
    document.documentElement.classList.toggle('overflow-hidden', open);
    (open ? menu.querySelector('[data-menu-fermer]') : openButton)?.focus();
}

openButton?.addEventListener('click', () => setMenu(true));
menu?.querySelector('[data-menu-fermer]')?.addEventListener('click', () => setMenu(false));
// Un clic sur un lien du menu (ex. « Fonctionnalités », une ancre de la même page) referme le menu.
menu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setMenu(false)));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu && !menu.hidden) {
        setMenu(false);
    }
});

/* 2. Recherche dans la FAQ : on cache les questions qui ne contiennent pas les mots tapés. */
const search = document.querySelector('[data-faq-recherche]');

function normalize(text) {
    // « Sécurité » et « securite » doivent se trouver l'un l'autre : on enlève les accents.
    return text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
}

search?.addEventListener('input', () => {
    const words = normalize(search.value).split(/\s+/).filter(Boolean);
    let visible = 0;

    document.querySelectorAll('[data-faq-groupe]').forEach((group) => {
        let groupVisible = 0;
        group.querySelectorAll('details').forEach((question) => {
            const text = normalize(question.textContent);
            const match = words.every((word) => text.includes(word));
            question.hidden = !match;
            groupVisible += match ? 1 : 0;
        });
        group.hidden = groupVisible === 0;
        visible += groupVisible;
    });

    const empty = document.querySelector('[data-faq-vide]');
    if (empty) {
        empty.hidden = visible > 0;
    }
});

// QA-12 : le curseur sur le premier champ en erreur.
focusFirstError();
