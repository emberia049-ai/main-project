# E2E fixture isolation

Signed-in Playwright specs share fixed users (`e2e-seller@bighouz.test`, `e2e-customer@bighouz.test`). Parallel workers caused races on seller KYC pending rows and payout requests.

## Mitigation (Phase 12)

1. **Playwright projects** in `playwright.config.ts`:
   - `guest` — smoke + admin-inertia (parallel)
   - `signed-in` — `signed-in-*.spec.ts` with `fullyParallel: false` and `workers: 1`
2. **`commerce:e2e-prepare`** still runs once before serve; it resets seller KYC pending gov-id, open payout requests, and customer cart.
3. **Customer checkout** spec asserts post-order **Unpaid** on order history (COD contract).

## CI recommendation

Keep `workers: 1` for `signed-in` project in CI. Guest smokes may stay parallel.

## Future (per-worker users)

- Per-worker fixture users (`e2e-seller-{worker}@…`) **deferred** until `signed-in` project parallelism is re-enabled (`docs/system-map.md` row 17). Phase 19: unchanged — `workers: 1` on `signed-in` remains the supported contract; admin finance E2E adds only guest-parallel admin specs.
- Customer checkout E2E now asserts `data-testid="customer-order-payment"` on order history for stable unpaid verification.