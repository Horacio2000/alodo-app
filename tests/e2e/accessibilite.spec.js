// Accessibilité des pages clés (axe-core) : aucune violation grave ou critique.
import { test } from '@playwright/test';
import { expectAccessible, expectNoHorizontalScroll, STORAGE } from './helpers.js';

const publicPages = { accueil: '/', connexion: '/connexion', contact: '/contact' };
for (const [name, url] of Object.entries(publicPages)) {
    test(`page publique : ${name}`, async ({ page }) => {
        await page.goto(url);
        await expectAccessible(page);
        await expectNoHorizontalScroll(page);
    });
}

test.describe('pages connectées', () => {
    test.use({ storageState: STORAGE });

    test('tableau de bord', async ({ page }) => {
        await page.goto('/tableau-de-bord');
        await expectAccessible(page);
        await expectNoHorizontalScroll(page);
    });

    test('page groupe, fiche membre et saisie de cotisation', async ({ page }) => {
        await page.goto('/tableau-de-bord');
        await page.getByRole('link', { name: /Tontine du lundi/ }).first().click();
        await expectAccessible(page);
        await expectNoHorizontalScroll(page);
        const groupUrl = page.url();

        await page.getByRole('link', { name: /Kossi/ }).first().click();
        await expectAccessible(page);
        await expectNoHorizontalScroll(page);

        await page.goto(`${groupUrl}/cotisations/nouvelle`);
        await expectAccessible(page);
        await expectNoHorizontalScroll(page);
    });
});
