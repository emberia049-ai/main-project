import fs from 'node:fs';
import path from 'node:path';
import { defineConfig, devices } from '@playwright/test';

const hotFile = path.join(process.cwd(), 'public', 'hot');
if (fs.existsSync(hotFile)) {
    fs.unlinkSync(hotFile);
}

const baseURL = process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8000';
const e2eWorkers = Math.max(1, Math.min(8, Number(process.env.COMMERCE_E2E_WORKERS ?? '2')));

export default defineConfig({
    testDir: './e2e',
    timeout: 60_000,
    expect: { timeout: 15_000 },
    forbidOnly: Boolean(process.env.CI),
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? 'github' : 'list',
    use: {
        baseURL,
        trace: 'on-first-retry',
        ...devices['Desktop Chrome'],
    },
    // Run guest first so signed-in specs hit a warm server after commerce:e2e-prepare (webServer).
    projects: [
        {
            name: 'guest',
            testMatch: /commerce-smoke\.spec\.ts|admin-inertia\.spec\.ts|admin-pos-cashier\.spec\.ts/,
            fullyParallel: true,
            workers: e2eWorkers,
        },
        {
            name: 'signed-in',
            testMatch: /signed-in-.*\.spec\.ts/,
            fullyParallel: true,
            workers: e2eWorkers,
            dependencies: ['guest'],
        },
    ],
    webServer: process.env.PLAYWRIGHT_SKIP_WEBSERVER
        ? undefined
        : {
              command: `php artisan commerce:e2e-prepare --workers=${e2eWorkers} && php artisan serve --host=127.0.0.1 --port=8000`,
              url: baseURL,
              reuseExistingServer: !process.env.CI,
              timeout: 120_000,
              env: {
                  ...process.env,
                  COMMERCE_E2E_FIXTURES: '1',
              },
          },
});