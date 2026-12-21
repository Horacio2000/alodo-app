// Outils partagés par les tests navigateur.
import AxeBuilder from '@axe-core/playwright';
import { expect } from '@playwright/test';

// Compte de test créé par database/seeders/E2eSeeder.php (base jetable, jamais en production).
export const PHONE = '0197000001';
export const PIN = '135790';

// Pour un test « connecté » : test.use({ storageState: STORAGE }) reprend la session ouverte par global-setup.js.
export const STORAGE = 'test-results/session.json';

// Échoue sur toute violation « serious » ou « critical » (règles WCAG 2.1 A et AA).
export async function expectAccessible(page) {
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    const serious = results.violations.filter((v) => ['serious', 'critical'].includes(v.impact));
    const report = serious.map((v) => `${v.impact} ${v.id} : ${v.help}\n  ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('\n  ')}`);
    expect(report, report.join('\n')).toEqual([]);
}

// Aucune page ne doit défiler sur le côté (QA-03).
export async function expectNoHorizontalScroll(page) {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow, `la page déborde de ${overflow}px`).toBeLessThanOrEqual(0);
}
