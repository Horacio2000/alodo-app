// QA-03 : sur un téléphone de 360 px, la barre de l'administration ne doit pas déborder.
import { test } from '@playwright/test';
import { expectNoHorizontalScroll, STORAGE } from './helpers.js';

test.use({ viewport: { width: 360, height: 740 }, storageState: STORAGE });

for (const url of ['/admin', '/admin/groupes', '/admin/comptes', '/admin/messages']) {
    test(`administration sans défilement horizontal : ${url}`, async ({ page }) => {
        await page.goto(url);
        await expectNoHorizontalScroll(page);
    });
}
