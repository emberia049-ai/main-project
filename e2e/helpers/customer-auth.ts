import { expect, type Page } from '@playwright/test';
import { e2eCustomerEmail } from './fixture-worker';

export const E2E_CUSTOMER_EMAIL = 'e2e-customer@bighouz.test';
export const E2E_CUSTOMER_PASSWORD = 'E2eSeller!2026';

export async function loginAsE2eCustomer(page: Page, workerIndex = 0): Promise<void> {
    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await page.locator('#app').waitFor({ state: 'attached', timeout: 30_000 });
    const email = page.locator('input[name="email"]');
    await email.waitFor({ state: 'visible', timeout: 30_000 });
    await email.fill(e2eCustomerEmail(workerIndex));
    await page.locator('input[name="password"]').fill(E2E_CUSTOMER_PASSWORD);
    await page.locator('form.bh-form').evaluate((form) => {
        (form as HTMLFormElement).requestSubmit();
    });
    await page.waitForURL((url) => !url.pathname.endsWith('/login'));
    await expect(page).not.toHaveURL(/\/login$/);
}