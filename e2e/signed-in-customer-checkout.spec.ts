import { test, expect } from '@playwright/test';
import { loginAsE2eCustomer } from './helpers/customer-auth';
import { CHECKOUT_PRODUCT_NAME } from './helpers/commerce-fixtures';
import { workerIndexFrom } from './helpers/fixture-worker';

test.describe('Signed-in customer checkout (browser)', () => {
    test('customer places a cash on delivery order', async ({ page }, testInfo) => {
        await loginAsE2eCustomer(page, workerIndexFrom(testInfo));
        await page.goto('/customer/checkout', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-checkout')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByText(CHECKOUT_PRODUCT_NAME)).toBeVisible();
        await expect(page.locator('.bh-checkout__submit')).toBeVisible();

        await page.locator('input[name="name"]').fill('E2E Customer');
        await page.locator('input[name="phone"]').fill('03009998877');
        await page.locator('textarea[name="address"]').fill('12 E2E Lane Lahore');
        await page.getByRole('button', { name: 'Place order' }).click();

        await page.waitForURL(/\/my-orders/, { timeout: 30_000 });
        await expect(page).toHaveURL(/\/my-orders/);
        await expect(page.locator('#app')).toHaveCount(1);
        await expect(page.locator('.bh-customer-orders')).toBeVisible();
        await expect(page.getByTestId('customer-order-payment').first()).toHaveText(/unpaid/i);
    });
});