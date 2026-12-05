import { test, expect } from '@playwright/test';
import { loginAsE2eCustomer } from './helpers/customer-auth';
import { CHECKOUT_PRODUCT_NAME } from './helpers/commerce-fixtures';
import { workerIndexFrom } from './helpers/fixture-worker';

test.describe('Signed-in customer checkout (browser)', () => {
    test('checkout blocks orders when no approved payment method is configured', async ({ page }, testInfo) => {
        await loginAsE2eCustomer(page, workerIndexFrom(testInfo));
        await page.goto('/customer/checkout', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.bh-checkout')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByText(CHECKOUT_PRODUCT_NAME)).toBeVisible();
        await expect(page.getByText('Checkout is unavailable until an approved payment method is configured.')).toBeVisible();
        await expect(page.getByRole('button', { name: 'Place order' })).toBeDisabled();

        const csrf = (await page.context().cookies()).find(cookie => cookie.name === 'XSRF-TOKEN');
        expect(csrf).toBeDefined();
        const response = await page.request.post('/customer/checkout', {
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf!.value) },
            data: {
                name: 'E2E Customer',
                phone: '03009998877',
                address: '12 E2E Lane Lahore',
                payment_method: 'cash_on_delivery',
            },
        });
        expect(response.status()).toBe(422);
        expect((await response.json()).errors).toHaveProperty('payment_method');
    });
});
