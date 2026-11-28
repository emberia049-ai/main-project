import { expect, type Page } from '@playwright/test';

export async function loginAsAdmin(page: Page, email = 'admin@bighouz.com', password = '123456'): Promise<void> {
    await page.goto('/admin/login');
    await page.waitForSelector('#app', { timeout: 30_000 });
    await page.locator('input[name="email"]').fill(email);
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: 'Login' }).click();
    await page.waitForURL(/\/admin(\/|$)/, { timeout: 30_000 });
    await expect(page.locator('#app')).toHaveCount(1);
}