import { test, expect } from '@playwright/test'
import { loginAsAdmin } from './helpers/admin-auth'

test.describe('Admin POS cashier (browser)', () => {
  test('signed-in admin opens POS cashier when addon is active', async ({ page }) => {
    await loginAsAdmin(page)
    const response = await page.goto('/admin/pos-manager', { waitUntil: 'domcontentloaded' })
  if (response && response.status() === 404) {
      test.skip(true, 'pos_system addon not activated in this database')
    }
    await expect(page.getByTestId('admin-pos-cashier')).toBeVisible({ timeout: 15_000 })
    await expect(page.getByRole('heading', { name: 'POS cashier' })).toBeVisible()
    await expect(page.getByTestId('pos-barcode-scan')).toBeVisible()
    await expect(page.getByTestId('pos-shipping-address')).toBeVisible()
    await expect(page.getByTestId('pos-shipping-address')).toHaveAttribute('data-autofill', '0')
    await expect(page.getByLabel('Street address')).toBeVisible()
    await expect(page.getByTestId('pos-line-discount')).toBeHidden()
    await expect(page.getByTestId('pos-order-discount')).toBeVisible()
  })
})