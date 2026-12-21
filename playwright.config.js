// Tests dans un vrai navigateur (QA lot 1) : ce que PHPUnit ne voit pas (mise en page, accessibilité).
// Lancer : npm run test:e2e   (le serveur Laravel doit tourner sur E2E_URL : voir tests/e2e/README.md)
import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: 'tests/e2e',
    globalSetup: './tests/e2e/global-setup.js',
    timeout: 30_000,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['github'], ['list']] : 'list',
    use: {
        baseURL: process.env.E2E_URL ?? 'http://127.0.0.1:8000',
        locale: 'fr-FR',
        trace: 'off',
        // En local, on peut utiliser le Chrome installé : E2E_CHANNEL=chrome
        channel: process.env.E2E_CHANNEL || undefined,
    },
    projects: [{ name: 'mobile', use: { ...devices['Pixel 5'], channel: process.env.E2E_CHANNEL || undefined } }],
});
