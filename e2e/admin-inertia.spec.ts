import { test, expect } from '@playwright/test';
import { loginAsAdmin } from './helpers/admin-auth';

test.describe('Admin Inertia layout (browser)', () => {
    test('signed-in admin dashboard shows admin workspace chrome', async ({ page }) => {
        await loginAsAdmin(page);
        if (!/\/admin$/.test(new URL(page.url()).pathname)) {
            await page.goto('/admin', { waitUntil: 'domcontentloaded' });
        }
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('navigation', { name: 'Admin navigation' })).toBeVisible();
        await expect(page.locator('.bh-admin-dashboard')).toBeVisible();
    });

    test('signed-in admin product moderation uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/moderation/products', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('navigation', { name: 'Admin navigation' })).toBeVisible();
        await expect(page.locator('.bh-admin-moderation')).toBeVisible();
    });

    test('signed-in admin seller KYC uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/seller-kyc', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('navigation', { name: 'Admin navigation' })).toBeVisible();
        await expect(page.getByTestId('admin-seller-kyc')).toBeVisible();
    });

    test('signed-in admin seller payouts uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/seller-payouts', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('navigation', { name: 'Admin navigation' })).toBeVisible();
        await expect(page.getByTestId('admin-seller-payouts')).toBeVisible();
    });

    test('signed-in admin courier payouts uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/courier-payouts', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('navigation', { name: 'Admin navigation' })).toBeVisible();
        await expect(page.getByTestId('admin-courier-payouts')).toBeVisible();
    });

    test('signed-in admin order fulfillment uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/fulfillment/orders', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('navigation', { name: 'Admin navigation' })).toBeVisible();
        await expect(page.getByTestId('admin-order-fulfillment')).toBeVisible();
    });

    test('signed-in admin COD remittances uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/cod-remittances', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('navigation', { name: 'Admin navigation' })).toBeVisible();
        await expect(page.getByTestId('admin-cod-remittances')).toBeVisible();
    });

    test('signed-in admin refund requests uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/refund-requests', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('navigation', { name: 'Admin navigation' })).toBeVisible();
        await expect(page.getByTestId('admin-refund-requests')).toBeVisible();
    });

    test('signed-in admin deposit requests uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/deposit-requests', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('navigation', { name: 'Admin navigation' })).toBeVisible();
        await expect(page.getByTestId('admin-deposit-requests')).toBeVisible();
    });

    test('signed-in admin commission settings uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/vendor_commission', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('navigation', { name: 'Admin navigation' })).toBeVisible();
        await expect(page.getByTestId('admin-commission-settings')).toBeVisible();
    });

    test('signed-in admin legacy products uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/products/all', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByTestId('admin-legacy-products')).toBeVisible();
    });

    test('signed-in admin legacy orders uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/all_orders', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByTestId('admin-legacy-orders')).toBeVisible();
    });

    test('signed-in admin reports hub uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/reports', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByTestId('admin-legacy-reports')).toBeVisible();
    });

    test('signed-in admin settings hub uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/settings', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByTestId('admin-settings-hub')).toBeVisible();
    });

    test('signed-in admin addon install uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/addons/create', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByTestId('admin-addons-create')).toBeVisible();
    });

    test('signed-in admin brand partners uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/brand-partners', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByTestId('admin-brand-partners')).toBeVisible();
    });

    test('signed-in admin legacy mega menu hub uses shared workspace', async ({ page }) => {
        await loginAsAdmin(page);
        await page.goto('/admin/legacy-admin', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-admin-workspace')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByTestId('admin-legacy-mega-menu')).toBeVisible();
    });
});