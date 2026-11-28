import { expect, type Page } from '@playwright/test';

export const E2E_SELLER_EMAIL = 'e2e-seller@bighouz.test';
export const E2E_SELLER_PASSWORD = 'E2eSeller!2026';

export async function loginAsE2eSeller(page: Page): Promise<void> {
    await page.goto('/seller/login', { waitUntil: 'domcontentloaded' });
    await page.locator('#app').waitFor({ state: 'attached', timeout: 30_000 });
    const email = page.locator('input[name="email"]');
    await email.waitFor({ state: 'visible', timeout: 30_000 });
    await email.fill(E2E_SELLER_EMAIL);
    await page.locator('input[name="password"]').fill(E2E_SELLER_PASSWORD);
    await page.locator('form.bh-form').evaluate((form) => {
        (form as HTMLFormElement).requestSubmit();
    });
    await page.waitForURL(/\/seller/);
    await expect(page).not.toHaveURL(/\/seller\/login/);
}