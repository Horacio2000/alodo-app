// Revue de sécurité F-5 : la Content-Security-Policy ne doit rien casser.
// Le navigateur signale dans la console chaque script, style ou image qu'elle bloque.
import { expect, test } from '@playwright/test';
import { STORAGE } from './helpers.js';

async function visit(page, url) {
    const blocked = [];
    page.on('console', (msg) => {
        if (/Content Security Policy|Refused to/i.test(msg.text())) blocked.push(msg.text());
    });
    await page.goto(url);
    await page.waitForLoadState('networkidle');
    return blocked;
}

for (const url of ['/', '/tarifs', '/contact', '/connexion', '/inscription']) {
    test(`F-5 : rien n'est bloqué sur ${url}`, async ({ page }) => {
        expect(await visit(page, url)).toEqual([]);
    });
}

test.describe('espace connecté', () => {
    test.use({ storageState: STORAGE });

    test('F-5 : rien n\'est bloqué, et le choix du membre recharge toujours la page', async ({ page }) => {
        expect(await visit(page, '/tableau-de-bord')).toEqual([]);
        await page.getByRole('link', { name: /Tontine du lundi/ }).first().click();
        const groupUrl = page.url();
        expect(await visit(page, groupUrl)).toEqual([]);
        expect(await visit(page, groupUrl + '/cotisations/nouvelle')).toEqual([]);

        // Ancien onchange="…" en ligne, maintenant dans app.js.
        const select = page.locator('#membership_id');
        const second = await select.locator('option:not([disabled])').nth(1).getAttribute('value');
        await select.selectOption(second);
        await page.waitForURL(new RegExp(`membre=${second}`));
    });
});
