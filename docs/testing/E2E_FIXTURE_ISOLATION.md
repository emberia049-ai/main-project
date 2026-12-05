# E2E fixture isolation

Signed-in Playwright specs use **per-worker** fixture users (`e2e-seller-w1@…`, `e2e-customer-w1@…`; worker 0 keeps legacy `e2e-seller@` / `e2e-customer@`). This avoids races on seller KYC pending rows, payout requests, and customer carts when the `signed-in` project runs in parallel.

## Mitigation (Phase 26 — Run 3)

1. **Playwright projects** in `playwright.config.ts`:
   - `guest` — smoke + admin-inertia (parallel)
   - `signed-in` — `signed-in-*.spec.ts` with `fullyParallel: true` and `workers` = `COMMERCE_E2E_WORKERS` (default **2**, max 8)
2. **`commerce:e2e-prepare --workers=N`** runs before `serve` when Playwright starts the webServer; seeds one seller/customer pair per worker plus checkout cart per worker.
3. **Auth helpers** (`e2e/helpers/seller-auth.ts`, `customer-auth.ts`) log in with `testInfo.parallelIndex % COMMERCE_E2E_WORKERS` via `e2e/helpers/fixture-worker.ts` (not raw `workerIndex` — the global Playwright pool can exceed fixture count).
4. **Customer checkout** verifies the no-gateway configuration in the browser: order placement stays disabled and the server rejects a direct COD submission. Run this spec with payment gateways disabled. Routed order creation and gateway handoff are covered separately by `tests/Feature/CustomerCheckoutTest.php`.
5. **Seller payout** uses a synthetic paid and delivered order so it meets the payout eligibility rules.

## CI recommendation

Set `COMMERCE_E2E_WORKERS` to match Playwright worker count for `signed-in` (default 2). Guest smokes may stay parallel.

## Config

- `config/commerce.php` → `e2e_fixture_workers` from `COMMERCE_E2E_WORKERS` (default 2).
- `commerce.e2e_fixtures` must be true in local/testing only (`CommerceE2eFixtureService`).
