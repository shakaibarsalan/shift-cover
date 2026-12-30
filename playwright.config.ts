import { defineConfig, devices } from '@playwright/test';

/** Runs against the containers of compose.yaml with fresh demo data: npm run e2e does both. */
export default defineConfig({
    testDir: 'e2e',
    workers: 1,
    retries: 0,
    reporter: process.env.CI ? [['github'], ['list']] : 'list',
    use: { ...devices['Desktop Chrome'], viewport: { width: 1360, height: 900 }, baseURL: 'http://localhost:8300', trace: 'retain-on-failure' },
});
