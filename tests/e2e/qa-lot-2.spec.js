// QA lot 2 : ce que seul un vrai navigateur peut voir (focus, mise en page à 360 px).
import { expect, test } from '@playwright/test';
import { STORAGE } from './helpers.js';

test.use({ viewport: { width: 360, height: 740 } });

test('QA-12 : après une erreur, le curseur va sur le premier champ en erreur', async ({ page }) => {
    await page.goto('/contact');
    await page.getByLabel('Votre nom').fill('Test QA');
    await page.getByLabel('Votre numéro WhatsApp').fill('12'); // numéro trop court : refusé par le serveur
    await page.getByLabel('Combien de membres').selectOption({ index: 1 });
    await page.getByLabel('Votre message').fill('Bonjour, ceci est un test.');
    await page.getByRole('button', { name: /Envoyer/ }).click();
    await page.waitForLoadState('load');

    const focused = await page.evaluate(() => ({ id: document.activeElement?.id, invalid: document.activeElement?.getAttribute('aria-invalid') }));
    expect(focused).toEqual({ id: 'phone', invalid: 'true' });
});

test.describe('espace connecté', () => {
    test.use({ storageState: STORAGE });

    async function openGroup(page) {
        await page.goto('/tableau-de-bord');
        await page.getByRole('link', { name: /Tontine du lundi/ }).first().click();
    }

    test('QA-14 : le bouton « Annuler » d\'une pénalité reste dans la carte', async ({ page }) => {
        await openGroup(page);
        await page.getByRole('link', { name: /Rachida/ }).first().click();
        const details = page.locator('details:has(summary:text-is("Annuler"))').first();
        await details.locator('summary').click();
        const button = details.getByRole('button', { name: 'OK' });
        await expect(button).toBeVisible();
        // Le champ « Motif » doit être utilisable : visible et assez large pour écrire.
        const input = details.getByPlaceholder('Motif');
        await expect(input).toBeVisible();
        expect((await input.boundingBox())?.width ?? 0).toBeGreaterThanOrEqual(140);

        const overflow = await details.evaluate((el) => {
            const card = el.closest('.carte') ?? el.closest('li') ?? document.body;
            const box = card.getBoundingClientRect();
            return Math.max(...[...el.querySelectorAll('input, button')].map((n) => n.getBoundingClientRect().right)) - box.right;
        });
        expect(overflow, `dépasse de ${overflow}px`).toBeLessThanOrEqual(0);
    });

    test('QA-15 : page du groupe lisible à 360 px', async ({ page }) => {
        await openGroup(page);

        // Le titre « Règles du groupe » tient sur une ligne.
        const title = page.getByRole('heading', { name: 'Règles du groupe' });
        // On compte les lignes du texte : chaque ligne a sa propre hauteur (top) dans le rendu.
        const lines = await title.evaluate((el) => {
            const range = document.createRange();
            range.selectNodeContents(el);
            return new Set([...range.getClientRects()].map((r) => Math.round(r.top))).size;
        });
        expect(lines).toBe(1);

        // « 2 mains » d'Ama est entièrement visible, pas coupé par « … ».
        const shares = page.getByText('2 mains').first();
        await expect(shares).toBeVisible();
        const clipped = await shares.evaluate((el) => {
            const box = el.getBoundingClientRect();
            let p = el.parentElement;
            while (p && getComputedStyle(p).overflow === 'visible') p = p.parentElement;
            return p ? box.right - p.getBoundingClientRect().right : 0;
        });
        expect(clipped, `« 2 mains » coupé de ${clipped}px`).toBeLessThanOrEqual(0);
    });
});
