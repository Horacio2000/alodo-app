// Connexion UNE seule fois avant tous les tests : la connexion est limitée à 10 essais par minute
// (anti-force brute). Les tests réutilisent ensuite la session enregistrée dans ce fichier.
import { chromium } from '@playwright/test';
import { PHONE, PIN, STORAGE } from './helpers.js';

export default async function globalSetup(config) {
    const { baseURL, channel } = config.projects[0].use;
    const browser = await chromium.launch({ channel });
    const page = await browser.newPage({ baseURL, locale: 'fr-FR' });
    await page.goto('/connexion');
    await page.getByLabel('Numéro de téléphone').fill(PHONE);
    await page.getByLabel(/Code PIN/).fill(PIN);
    await page.getByRole('button', { name: /Se connecter/ }).click();
    await page.waitForURL(/tableau-de-bord/);
    await page.context().storageState({ path: STORAGE });
    await browser.close();
}
