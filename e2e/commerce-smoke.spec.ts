import { test, expect } from '@playwright/test';

test.describe('Commerce smoke (browser)', () => {
    test('storefront home loads', async ({ page }) => {
        const response = await page.goto('/');
        expect(response?.status()).toBeLessThan(400);
        await expect(page.locator('#app')).toHaveCount(1);
    });

    test('customer login page loads', async ({ page }) => {
        const response = await page.goto('/login');
        expect(response?.status()).toBeLessThan(400);
        await expect(page).toHaveURL(/login/);
        await expect(page.locator('#app')).toHaveCount(1);
    });

    test('guest checkout redirects to customer login', async ({ page }) => {
        const response = await page.goto('/customer/checkout', { waitUntil: 'domcontentloaded' });
        expect(response?.status()).toBeLessThan(500);
        await expect(page).toHaveURL(/\/login/);
        await expect(page.locator('#app')).toHaveCount(1);
    });

    test('seller KYC is not public', async ({ page }) => {
        const response = await page.goto('/seller/kyc', { waitUntil: 'domcontentloaded' });
        expect([404, 403]).toContain(response?.status() ?? 0);
    });

    test('admin seller payouts require auth', async ({ page }) => {
        await page.goto('/admin/seller-payouts', { waitUntil: 'domcontentloaded' });
        await expect(page).not.toHaveURL(/\/admin\/seller-payouts$/);
    });

    test('admin dashboard requires auth', async ({ page }) => {
        await page.goto('/admin', { waitUntil: 'domcontentloaded' });
        await expect(page).not.toHaveURL(/\/admin$/);
    });
});