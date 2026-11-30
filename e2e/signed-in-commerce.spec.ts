import fs from 'node:fs';
import path from 'node:path';
import { test, expect } from '@playwright/test';
import { loginAsE2eSeller } from './helpers/seller-auth';
import { workerIndexFrom } from './helpers/fixture-worker';

const signedInEnabled = ['1', 'true', 'yes', 'on'].includes(
    (process.env.COMMERCE_E2E_FIXTURES ?? '').toLowerCase(),
);

const describeSignedIn = signedInEnabled ? test.describe : test.describe.skip;

describeSignedIn('Signed-in commerce (browser)', () => {

    test('seller uploads a KYC document', async ({ page }, testInfo) => {
        await loginAsE2eSeller(page, workerIndexFrom(testInfo));
        await page.goto('/seller/kyc');
        await expect(page.locator('h1')).toContainText('Seller KYC');
        await expect(page.getByRole('heading', { name: 'Government ID' })).toBeVisible();

        const csrf = (await page.locator('meta[name="csrf-token"]').getAttribute('content')) ?? '';
        const upload = await page.request.post('/seller/kyc/documents', {
            multipart: {
                _token: csrf,
                document_type: 'government_id',
                document: {
                    name: 'kyc-id.pdf',
                    mimeType: 'application/pdf',
                    buffer: fs.readFileSync(path.join(__dirname, 'fixtures', 'kyc-id.pdf')),
                },
            },
        });
        expect(upload.status()).toBeLessThan(400);

        await page.goto('/seller/kyc');
        await expect(page.locator('.bh-kyc__status')).toContainText('KYC pending review', { timeout: 30_000 });
    });

    test('seller requests a partial payout', async ({ page }, testInfo) => {
        await loginAsE2eSeller(page, workerIndexFrom(testInfo));
        await page.goto('/seller/payouts');
        await expect(page.locator('h1')).toBeVisible();
        await expect(page.locator('text=Eligible payout')).toBeVisible();

        const amountInput = page.locator('input[name="amount"]');
        await amountInput.fill('15.50');
        await page.locator('form.bh-payout__request button[type="submit"]').click();

        await expect(page.locator('text=Pending payout 15.50 pending')).toBeVisible({ timeout: 20_000 });
    });
});